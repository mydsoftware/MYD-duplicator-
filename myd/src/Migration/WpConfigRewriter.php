<?php
namespace MYD\\Duplicator\\Migration;

use RuntimeException;

final class WpConfigRewriter
{
    /**
     * Rewrites exactly one literal DB_NAME definition without evaluating wp-config.php.
     *
     * @param string $source PHP source from wp-config.php
     * @param string $databaseName
     * @return string
     */
    public function rewriteDatabaseName($source, $databaseName)
    {
        if (!is_string($source) || $source === '' || !is_string($databaseName) || !preg_match('/^[A-Za-z0-9_]{1,64}$/', $databaseName)) {
            throw new RuntimeException('WordPress config input or target database name is invalid.');
        }

        $tokens = token_get_all($source);
        $offset = 0;
        $matches = array();
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            $text = is_array($token) ? $token[1] : $token;
            if (!is_array($token) || $token[0] !== T_STRING || strtolower($text) !== 'define') {
                $offset += strlen($text);
                continue;
            }

            $previous = $this->previousSignificantToken($tokens, $i - 1);
            if ($previous === '->' || $previous === '::' || (is_array($previous) && $previous[0] === T_FUNCTION)) {
                $offset += strlen($text);
                continue;
            }

            $open = $this->nextSignificantIndex($tokens, $i + 1);
            if ($open === null || $this->tokenText($tokens[$open]) !== '(') {
                $offset += strlen($text);
                continue;
            }
            $first = $this->nextSignificantIndex($tokens, $open + 1);
            if ($first === null || !is_array($tokens[$first]) || $tokens[$first][0] !== T_CONSTANT_ENCAPSED_STRING) {
                $offset += strlen($text);
                continue;
            }
            $constantName = $this->decodeStringLiteral($tokens[$first][1]);
            if ($constantName !== 'DB_NAME') {
                $offset += strlen($text);
                continue;
            }

            $comma = $this->nextSignificantIndex($tokens, $first + 1);
            $second = $comma === null ? null : $this->nextSignificantIndex($tokens, $comma + 1);
            if ($comma === null || $this->tokenText($tokens[$comma]) !== ',' || $second === null) {
                throw new RuntimeException('DB_NAME definition has an unsupported argument structure.');
            }
            if (!is_array($tokens[$second]) || $tokens[$second][0] !== T_CONSTANT_ENCAPSED_STRING) {
                throw new RuntimeException('DB_NAME must use a literal string before MYD can rewrite it safely.');
            }

            $literal = $tokens[$second][1];
            $literalOffset = $this->tokenOffset($tokens, $second);
            $matches[] = array('offset' => $literalOffset, 'length' => strlen($literal), 'replacement' => var_export($databaseName, true));
            $offset += strlen($text);
        }

        if (count($matches) !== 1) {
            throw new RuntimeException('Exactly one literal DB_NAME definition is required; found ' . count($matches) . '.');
        }

        $match = $matches[0];
        return substr_replace($source, $match['replacement'], $match['offset'], $match['length']);
    }

    private function nextSignificantIndex(array $tokens, $start)
    {
        for ($i = $start, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if (is_array($token) && in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                continue;
            }
            return $i;
        }
        return null;
    }

    private function previousSignificantToken(array $tokens, $start)
    {
        for ($i = $start; $i >= 0; $i--) {
            $token = $tokens[$i];
            if (is_array($token) && in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                continue;
            }
            return $token;
        }
        return null;
    }

    private function tokenText($token)
    {
        return is_array($token) ? $token[1] : $token;
    }

    private function tokenOffset(array $tokens, $targetIndex)
    {
        $offset = 0;
        for ($i = 0; $i < $targetIndex; $i++) {
            $offset += strlen($this->tokenText($tokens[$i]));
        }
        return $offset;
    }

    private function decodeStringLiteral($literal)
    {
        $quote = substr($literal, 0, 1);
        $value = substr($literal, 1, -1);
        if ($quote === "'") {
            return str_replace(array("\\\\", "\\'"), array("\\", "'"), $value);
        }
        if ($quote === '"') {
            return stripcslashes($value);
        }
        throw new RuntimeException('Unsupported PHP string literal.');
    }
}
