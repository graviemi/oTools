<?php

/**
 * Analyseur sémantique d'expressions booléennes
 * Supporte les chaînes de comparaisons : a < b < c => (a < b) AND (b < c)
 *
 * Grammaire (par ordre de priorité croissante) :
 *   expression  → or_expr
 *   or_expr     → and_expr ( ('OR' | '||') and_expr )*
 *   and_expr    → not_expr ( ('AND' | '&&') not_expr )*
 *   not_expr    → ('NOT' | '!') not_expr | comparison
 *   comparison  → additive ( op additive )*        ← boucle = chaînes a < b < c
 *   additive    → term ( ('+' | '-') term )*
 *   term        → unary ( ('*' | '/') unary )*
 *   unary       → '-' unary | primary
 *   primary     → NUMBER | STRING | BOOL | NULL | IDENTIFIER ('(' args ')') | '(' expression ')'
 */

// ---------------------------------------------------------------------------
// Lexer
// ---------------------------------------------------------------------------

class TokenType
{
    const NUMBER     = 'NUMBER';
    const STRING     = 'STRING';
    const BOOL       = 'BOOL';
    const NULL       = 'NULL';
    const IDENTIFIER = 'IDENTIFIER';
    const AND        = 'AND';
    const OR         = 'OR';
    const NOT        = 'NOT';
    const COMPARE_OP = 'COMPARE_OP';   // < > <= >= == != === !==
    const PLUS       = 'PLUS';
    const MINUS      = 'MINUS';
    const STAR       = 'STAR';
    const SLASH      = 'SLASH';
    const LPAREN     = 'LPAREN';
    const RPAREN     = 'RPAREN';
    const COMMA      = 'COMMA';
    const EOF        = 'EOF';
}

class Token
{
    public function __construct(
        public readonly string $type,
        public readonly mixed  $value,
        public readonly int    $pos
    ) {}

    public function __toString(): string
    {
        return "Token({$this->type}, " . json_encode($this->value) . ")";
    }
}

class Lexer
{
    private int $pos = 0;
    private int $len;

    /** @var Token[] */
    private array $tokens = [];

    private static array $KEYWORDS = [
        'and'  => TokenType::AND,
        'or'   => TokenType::OR,
        'not'  => TokenType::NOT,
        'true' => TokenType::BOOL,
        'false'=> TokenType::BOOL,
        'null' => TokenType::NULL,
    ];

    private static array $COMPARE_OPS = ['===', '!==', '<=', '>=', '==', '!=', '<', '>'];

    public function __construct(private readonly string $source)
    {
        $this->len = strlen($source);
    }

    /** @return Token[] */
    public function tokenize(): array
    {
        while ($this->pos < $this->len) {
            $this->skipWhitespace();
            if ($this->pos >= $this->len) break;

            $start = $this->pos;
            $ch    = $this->source[$this->pos];

            // Nombres
            if (ctype_digit($ch) || ($ch === '.' && isset($this->source[$this->pos + 1]) && ctype_digit($this->source[$this->pos + 1]))) {
                $this->tokens[] = $this->readNumber($start);
                continue;
            }

            // Chaînes
            if ($ch === '"' || $ch === "'") {
                $this->tokens[] = $this->readString($ch, $start);
                continue;
            }

            // Identifiants / mots-clés
            if (ctype_alpha($ch) || $ch === '_') {
                $this->tokens[] = $this->readIdentifier($start);
                continue;
            }

            // Opérateurs de comparaison (ordre important : 3 chars avant 2 avant 1)
            foreach (self::$COMPARE_OPS as $op) {
                if (substr($this->source, $this->pos, strlen($op)) === $op) {
                    $this->tokens[] = new Token(TokenType::COMPARE_OP, $op, $start);
                    $this->pos += strlen($op);
                    continue 2;
                }
            }

            // Opérateurs logiques symboliques
            if ($ch === '&' && ($this->source[$this->pos + 1] ?? '') === '&') {
                $this->tokens[] = new Token(TokenType::AND, '&&', $start);
                $this->pos += 2;
                continue;
            }
            if ($ch === '|' && ($this->source[$this->pos + 1] ?? '') === '|') {
                $this->tokens[] = new Token(TokenType::OR, '||', $start);
                $this->pos += 2;
                continue;
            }
            if ($ch === '!') {
                $this->tokens[] = new Token(TokenType::NOT, '!', $start);
                $this->pos++;
                continue;
            }

            // Opérateurs arithmétiques et ponctuation
            $simple = [
                '+' => TokenType::PLUS,
                '-' => TokenType::MINUS,
                '*' => TokenType::STAR,
                '/' => TokenType::SLASH,
                '(' => TokenType::LPAREN,
                ')' => TokenType::RPAREN,
                ',' => TokenType::COMMA,
            ];
            if (isset($simple[$ch])) {
                $this->tokens[] = new Token($simple[$ch], $ch, $start);
                $this->pos++;
                continue;
            }

            throw new \RuntimeException("Caractère inattendu '{$ch}' à la position {$this->pos}");
        }

        $this->tokens[] = new Token(TokenType::EOF, null, $this->pos);
        return $this->tokens;
    }

    private function skipWhitespace(): void
    {
        while ($this->pos < $this->len && ctype_space($this->source[$this->pos])) {
            $this->pos++;
        }
    }

    private function readNumber(int $start): Token
    {
        $buf = '';
        while ($this->pos < $this->len && (ctype_digit($this->source[$this->pos]) || $this->source[$this->pos] === '.')) {
            $buf .= $this->source[$this->pos++];
        }
        return new Token(TokenType::NUMBER, str_contains($buf, '.') ? (float)$buf : (int)$buf, $start);
    }

    private function readString(string $quote, int $start): Token
    {
        $this->pos++; // skip opening quote
        $buf = '';
        while ($this->pos < $this->len && $this->source[$this->pos] !== $quote) {
            if ($this->source[$this->pos] === '\\') {
                $this->pos++;
                $buf .= match($this->source[$this->pos] ?? '') {
                    'n'  => "\n", 't' => "\t", '\\' => "\\",
                    '"'  => '"',  "'" => "'",
                    default => '\\' . $this->source[$this->pos],
                };
            } else {
                $buf .= $this->source[$this->pos];
            }
            $this->pos++;
        }
        $this->pos++; // skip closing quote
        return new Token(TokenType::STRING, $buf, $start);
    }

    private function readIdentifier(int $start): Token
    {
        $buf = '';
        while ($this->pos < $this->len && (ctype_alnum($this->source[$this->pos]) || $this->source[$this->pos] === '_')) {
            $buf .= $this->source[$this->pos++];
        }
        $lower = strtolower($buf);
        if (isset(self::$KEYWORDS[$lower])) {
            $type  = self::$KEYWORDS[$lower];
            $value = match($lower) {
                'true'  => true,
                'false' => false,
                'null'  => null,
                default => $buf,
            };
            return new Token($type, $value, $start);
        }
        return new Token(TokenType::IDENTIFIER, $buf, $start);
    }
}

// ---------------------------------------------------------------------------
// AST Nodes
// ---------------------------------------------------------------------------

abstract class Node {}

class NumberNode extends Node
{
    public function __construct(public readonly int|float $value) {}
}

class StringNode extends Node
{
    public function __construct(public readonly string $value) {}
}

class BoolNode extends Node
{
    public function __construct(public readonly bool $value) {}
}

class NullNode extends Node {}

class VariableNode extends Node
{
    public function __construct(public readonly string $name) {}
}

class FunctionCallNode extends Node
{
    public function __construct(
        public readonly string $name,
        /** @var Node[] */
        public readonly array  $args
    ) {}
}

class UnaryNode extends Node
{
    public function __construct(
        public readonly string $op,   // '-' | 'NOT'
        public readonly Node   $operand
    ) {}
}

class BinaryNode extends Node
{
    public function __construct(
        public readonly string $op,
        public readonly Node   $left,
        public readonly Node   $right
    ) {}
}

/**
 * Nœud pour une chaîne de comparaisons : a < b < c
 * Sémantique : (a < b) AND (b < c), avec b évalué une seule fois.
 */
class ComparisonChainNode extends Node
{
    /**
     * @param Node   $first   Premier terme (ex: a)
     * @param array  $chain   [ ['op' => '<', 'right' => Node(b)], ['op' => '<', 'right' => Node(c)] ]
     */
    public function __construct(
        public readonly Node  $first,
        public readonly array $chain
    ) {}
}

// ---------------------------------------------------------------------------
// Parser
// ---------------------------------------------------------------------------

class Parser
{
    private int $pos = 0;

    /** @param Token[] $tokens */
    public function __construct(private readonly array $tokens) {}

    public function parse(): Node
    {
        $node = $this->parseExpression();
        $this->expect(TokenType::EOF);
        return $node;
    }

    // expression → or_expr
    private function parseExpression(): Node
    {
        return $this->parseOr();
    }

    // or_expr → and_expr ( ('OR' | '||') and_expr )*
    private function parseOr(): Node
    {
        $left = $this->parseAnd();
        while ($this->current()->type === TokenType::OR) {
            $this->consume();
            $right = $this->parseAnd();
            $left  = new BinaryNode('OR', $left, $right);
        }
        return $left;
    }

    // and_expr → not_expr ( ('AND' | '&&') not_expr )*
    private function parseAnd(): Node
    {
        $left = $this->parseNot();
        while ($this->current()->type === TokenType::AND) {
            $this->consume();
            $right = $this->parseNot();
            $left  = new BinaryNode('AND', $left, $right);
        }
        return $left;
    }

    // not_expr → ('NOT' | '!') not_expr | comparison
    private function parseNot(): Node
    {
        if ($this->current()->type === TokenType::NOT) {
            $this->consume();
            return new UnaryNode('NOT', $this->parseNot());
        }
        return $this->parseComparison();
    }

    /**
     * comparison → additive ( op additive )*
     *
     * La boucle while produit naturellement un ComparisonChainNode
     * quand il y a plus d'une comparaison, ou un BinaryNode simple sinon.
     */
    private function parseComparison(): Node
    {
        $first = $this->parseAdditive();
        $chain = [];

        while ($this->current()->type === TokenType::COMPARE_OP) {
            $op    = $this->consume()->value;
            $right = $this->parseAdditive();
            $chain[] = ['op' => $op, 'right' => $right];
        }

        if (empty($chain)) {
            return $first;
        }
        if (count($chain) === 1) {
            return new BinaryNode($chain[0]['op'], $first, $chain[0]['right']);
        }
        return new ComparisonChainNode($first, $chain);
    }

    // additive → term ( ('+' | '-') term )*
    private function parseAdditive(): Node
    {
        $left = $this->parseTerm();
        while (in_array($this->current()->type, [TokenType::PLUS, TokenType::MINUS])) {
            $op    = $this->consume()->value;
            $right = $this->parseTerm();
            $left  = new BinaryNode($op, $left, $right);
        }
        return $left;
    }

    // term → unary ( ('*' | '/') unary )*
    private function parseTerm(): Node
    {
        $left = $this->parseUnary();
        while (in_array($this->current()->type, [TokenType::STAR, TokenType::SLASH])) {
            $op    = $this->consume()->value;
            $right = $this->parseUnary();
            $left  = new BinaryNode($op, $left, $right);
        }
        return $left;
    }

    // unary → '-' unary | primary
    private function parseUnary(): Node
    {
        if ($this->current()->type === TokenType::MINUS) {
            $this->consume();
            return new UnaryNode('-', $this->parseUnary());
        }
        return $this->parsePrimary();
    }

    // primary → NUMBER | STRING | BOOL | NULL | IDENTIFIER ('(' args ')') | '(' expression ')'
    private function parsePrimary(): Node
    {
        $tok = $this->current();

        if ($tok->type === TokenType::NUMBER) {
            $this->consume();
            return new NumberNode($tok->value);
        }
        if ($tok->type === TokenType::STRING) {
            $this->consume();
            return new StringNode($tok->value);
        }
        if ($tok->type === TokenType::BOOL) {
            $this->consume();
            return new BoolNode($tok->value);
        }
        if ($tok->type === TokenType::NULL) {
            $this->consume();
            return new NullNode();
        }
        if ($tok->type === TokenType::IDENTIFIER) {
            $name = $this->consume()->value;
            // Appel de fonction ?
            if ($this->current()->type === TokenType::LPAREN) {
                $this->consume(); // '('
                $args = [];
                if ($this->current()->type !== TokenType::RPAREN) {
                    $args[] = $this->parseExpression();
                    while ($this->current()->type === TokenType::COMMA) {
                        $this->consume();
                        $args[] = $this->parseExpression();
                    }
                }
                $this->expect(TokenType::RPAREN);
                return new FunctionCallNode($name, $args);
            }
            return new VariableNode($name);
        }
        if ($tok->type === TokenType::LPAREN) {
            $this->consume();
            $node = $this->parseExpression();
            $this->expect(TokenType::RPAREN);
            return $node;
        }

        throw new \RuntimeException(
            "Jeton inattendu {$tok} à la position {$tok->pos}"
        );
    }

    // --- Helpers ---

    private function current(): Token
    {
        return $this->tokens[$this->pos];
    }

    private function consume(): Token
    {
        return $this->tokens[$this->pos++];
    }

    private function expect(string $type): Token
    {
        $tok = $this->current();
        if ($tok->type !== $type) {
            throw new \RuntimeException(
                "Attendu {$type}, obtenu {$tok->type} à la position {$tok->pos}"
            );
        }
        return $this->consume();
    }
}

// ---------------------------------------------------------------------------
// Evaluator
// ---------------------------------------------------------------------------

class Evaluator
{
    /** @var array<string, callable> */
    private array $functions = [];

    /**
     * @param array<string, mixed> $variables  Environnement d'évaluation
     */
    public function __construct(private array $variables = [])
    {
        // Fonctions built-in
        $this->functions['abs']   = fn($x)    => abs($x);
        $this->functions['min']   = fn(...$a) => min($a);
        $this->functions['max']   = fn(...$a) => max($a);
        $this->functions['len']   = fn($s)    => is_string($s) ? strlen($s) : count($s);
        $this->functions['upper'] = fn($s)    => strtoupper($s);
        $this->functions['lower'] = fn($s)    => strtolower($s);
    }

    public function registerFunction(string $name, callable $fn): void
    {
        $this->functions[$name] = $fn;
    }

    public function setVariable(string $name, mixed $value): void
    {
        $this->variables[$name] = $value;
    }

    public function evaluate(Node $node): mixed
    {
        return match(true) {
            $node instanceof NumberNode         => $node->value,
            $node instanceof StringNode         => $node->value,
            $node instanceof BoolNode           => $node->value,
            $node instanceof NullNode           => null,
            $node instanceof VariableNode       => $this->evalVariable($node),
            $node instanceof FunctionCallNode   => $this->evalFunction($node),
            $node instanceof UnaryNode          => $this->evalUnary($node),
            $node instanceof BinaryNode         => $this->evalBinary($node),
            $node instanceof ComparisonChainNode => $this->evalChain($node),
            default => throw new \RuntimeException('Nœud inconnu : ' . get_class($node)),
        };
    }

    private function evalVariable(VariableNode $node): mixed
    {
        if (!array_key_exists($node->name, $this->variables)) {
            throw new \RuntimeException("Variable non définie : '{$node->name}'");
        }
        return $this->variables[$node->name];
    }

    private function evalFunction(FunctionCallNode $node): mixed
    {
        if (!isset($this->functions[$node->name])) {
            throw new \RuntimeException("Fonction non définie : '{$node->name}'");
        }
        $args = array_map(fn($a) => $this->evaluate($a), $node->args);
        return ($this->functions[$node->name])(...$args);
    }

    private function evalUnary(UnaryNode $node): mixed
    {
        $val = $this->evaluate($node->operand);
        return match($node->op) {
            '-'   => -$val,
            'NOT' => !$val,
            default => throw new \RuntimeException("Opérateur unaire inconnu : {$node->op}"),
        };
    }

    private function evalBinary(BinaryNode $node): mixed
    {
        // Court-circuit pour AND/OR
        if ($node->op === 'AND') {
            return $this->evaluate($node->left) && $this->evaluate($node->right);
        }
        if ($node->op === 'OR') {
            return $this->evaluate($node->left) || $this->evaluate($node->right);
        }

        $l = $this->evaluate($node->left);
        $r = $this->evaluate($node->right);

        return match($node->op) {
            '<'   => $l < $r,
            '>'   => $l > $r,
            '<='  => $l <= $r,
            '>='  => $l >= $r,
            '=='  => $l == $r,
            '!='  => $l != $r,
            '===' => $l === $r,
            '!==' => $l !== $r,
            '+'   => $l + $r,
            '-'   => $l - $r,
            '*'   => $l * $r,
            '/'   => $r == 0
                        ? throw new \RuntimeException("Division par zéro")
                        : $l / $r,
            default => throw new \RuntimeException("Opérateur inconnu : {$node->op}"),
        };
    }

    /**
     * Évaluation d'une chaîne de comparaisons : a < b < c
     *
     * — b est évalué une seule fois (valeur mise en cache)
     * — court-circuit : si une comparaison est fausse, les suivantes ne sont pas évaluées
     */
    private function evalChain(ComparisonChainNode $node): bool
    {
        $left = $this->evaluate($node->first);

        foreach ($node->chain as ['op' => $op, 'right' => $rightNode]) {
            $right = $this->evaluate($rightNode);

            $ok = match($op) {
                '<'  => $left < $right,
                '>'  => $left > $right,
                '<=' => $left <= $right,
                '>=' => $left >= $right,
                '==' => $left == $right,
                '!=' => $left != $right,
                default => throw new \RuntimeException("Opérateur de comparaison inconnu : {$op}"),
            };

            if (!$ok) return false;  // court-circuit

            $left = $right;           // b devient la borne gauche de la comparaison suivante
        }

        return true;
    }
}

// ---------------------------------------------------------------------------
// Facade : point d'entrée principal
// ---------------------------------------------------------------------------

class BooleanParser
{
    private Evaluator $evaluator;

    public function __construct(array $variables = [])
    {
        $this->evaluator = new Evaluator($variables);
    }

    public function registerFunction(string $name, callable $fn): static
    {
        $this->evaluator->registerFunction($name, $fn);
        return $this;
    }

    public function setVariable(string $name, mixed $value): static
    {
        $this->evaluator->setVariable($name, $value);
        return $this;
    }

    public function evaluate(string $expression): mixed
    {
        $tokens = (new Lexer($expression))->tokenize();
        $ast    = (new Parser($tokens))->parse();
        return $this->evaluator->evaluate($ast);
    }

    public function parse(string $expression): Node
    {
        $tokens = (new Lexer($expression))->tokenize();
        return (new Parser($tokens))->parse();
    }
}

// ---------------------------------------------------------------------------
// Tests
// ---------------------------------------------------------------------------

$vars = ['a' => 1, 'b' => 5, 'c' => 10, 'age' => 25, 'score' => 87, 'name' => 'Alice'];
$parser = new BooleanParser($vars);

$tests = [
    // Chaînes de comparaisons
    'a < b < c'           => true,
    '1 < 5 < 10'          => true,
    '1 < 5 < 3'           => false,
    'a <= b <= c'         => true,
    '0 < a < b < c < 100' => true,

    // Booléens classiques
    'a < b AND b < c'     => true,
    'a > b OR b < c'      => true,
    'NOT a > b'           => true,

    // Arithmétique
    'a + 2 < b'           => true,
    'score > 80 AND age >= 18 AND age < 65' => true,

    // Fonctions
    'len(name) > 3'       => true,
    'upper(name) == "ALICE"' => true,

    // Imbrication
    '(a < b) AND (b < c OR c > 100)' => true,
];

echo "=== Tests BooleanParser ===\n\n";
$ok = 0; $fail = 0;
foreach ($tests as $expr => $expected) {
    try {
        $result  = $parser->evaluate($expr);
        $pass    = $result === $expected;
        $symbol  = $pass ? '✓' : '✗';
        $pass ? $ok++ : $fail++;
        printf("%s  %-45s => %s\n", $symbol, $expr, json_encode($result));
    } catch (\Throwable $e) {
        $fail++;
        printf("✗  %-45s => ERREUR: %s\n", $expr, $e->getMessage());
    }
}

echo "\n--- {$ok} réussis, {$fail} échoués ---\n";
