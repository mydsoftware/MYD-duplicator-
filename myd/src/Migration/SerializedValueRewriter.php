<?php
namespace MYD\Duplicator\Migration;

use RuntimeException;

final class SerializedValueRewriter
{
    public function rewrite($value, $search, $replace)
    {
        if (!is_string($value)) { return $value; }
        if (!is_string($search) || $search === '' || !is_string($replace)) {
            throw new RuntimeException('Search text must be non-empty and replacement must be a string.');
        }
        if (!preg_match('/^(?:N;|[bid]:|s:[0-9]+:"|a:[0-9]+:\{|O:[0-9]+:"|C:[0-9]+:"|R:[0-9]+;|r:[0-9]+;|E:[0-9]+:")/', $value)) {
            return str_replace($search, $replace, $value);
        }
        $offset = 0;
        $rewritten = $this->parseValue($value, $offset, $search, $replace, true, 0);
        if ($offset !== strlen($value)) { throw new RuntimeException('Serialized value contains trailing data.'); }
        return $rewritten;
    }

    private function parseValue($input, &$offset, $search, $replace, $rewriteStrings, $depth)
    {
        if ($depth > 128 || $offset >= strlen($input)) { throw new RuntimeException('Serialized value is truncated or too deeply nested.'); }
        $remaining = substr($input, $offset);

        if (substr($remaining, 0, 2) === 'N;') { $offset += 2; return 'N;'; }
        if (preg_match('/^([bid]):([^;]*);/', $remaining, $match)) {
            $offset += strlen($match[0]);
            return $match[0];
        }
        if (preg_match('/^([Rr]):([0-9]+);/', $remaining, $match)) {
            $offset += strlen($match[0]);
            return $match[0];
        }
        if (preg_match('/^s:([0-9]+):"/', $remaining, $match)) {
            $offset += strlen($match[0]);
            $length = (int) $match[1];
            if ($length < 0 || $offset + $length + 2 > strlen($input)) { throw new RuntimeException('Serialized string length is invalid.'); }
            $payload = substr($input, $offset, $length);
            $offset += $length;
            if (substr($input, $offset, 2) !== '";') { throw new RuntimeException('Serialized string terminator is invalid.'); }
            $offset += 2;
            if ($rewriteStrings) { $payload = str_replace($search, $replace, $payload); }
            return 's:' . strlen($payload) . ':"' . $payload . '";';
        }
        if (preg_match('/^a:([0-9]+):\{/', $remaining, $match)) {
            $count = (int) $match[1];
            $offset += strlen($match[0]);
            $output = $match[0];
            if ($count > 1000000) { throw new RuntimeException('Serialized array element limit exceeded.'); }
            for ($i = 0; $i < $count; $i++) {
                $output .= $this->parseValue($input, $offset, $search, $replace, false, $depth + 1);
                $output .= $this->parseValue($input, $offset, $search, $replace, $rewriteStrings, $depth + 1);
            }
            if (substr($input, $offset, 1) !== '}') { throw new RuntimeException('Serialized array terminator is invalid.'); }
            $offset++;
            return $output . '}';
        }
        if (preg_match('/^O:([0-9]+):"/', $remaining, $match)) {
            $offset += strlen($match[0]);
            $classLength = (int) $match[1];
            $className = substr($input, $offset, $classLength);
            if (strlen($className) !== $classLength) { throw new RuntimeException('Serialized object class name is truncated.'); }
            $offset += $classLength;
            if (substr($input, $offset, 2) !== '":') { throw new RuntimeException('Serialized object header is invalid.'); }
            $offset += 2;
            if (!preg_match('/^([0-9]+):\{/', substr($input, $offset), $properties)) { throw new RuntimeException('Serialized object property count is invalid.'); }
            $count = (int) $properties[1];
            $offset += strlen($properties[0]);
            if ($count > 1000000) { throw new RuntimeException('Serialized object property limit exceeded.'); }
            $output = $match[0] . $className . '":' . $properties[0];
            for ($i = 0; $i < $count; $i++) {
                $output .= $this->parseValue($input, $offset, $search, $replace, false, $depth + 1);
                $output .= $this->parseValue($input, $offset, $search, $replace, $rewriteStrings, $depth + 1);
            }
            if (substr($input, $offset, 1) !== '}') { throw new RuntimeException('Serialized object terminator is invalid.'); }
            $offset++;
            return $output . '}';
        }
        if (preg_match('/^C:([0-9]+):"/', $remaining, $match)) {
            $offset += strlen($match[0]);
            $classLength = (int) $match[1];
            $className = substr($input, $offset, $classLength);
            if (strlen($className) !== $classLength) { throw new RuntimeException('Custom serialized class name is truncated.'); }
            $offset += $classLength;
            if (substr($input, $offset, 2) !== '":') { throw new RuntimeException('Custom serialized header is invalid.'); }
            $offset += 2;
            if (!preg_match('/^([0-9]+):\{/', substr($input, $offset), $dataMatch)) { throw new RuntimeException('Custom serialized payload length is invalid.'); }
            $dataLength = (int) $dataMatch[1];
            $offset += strlen($dataMatch[0]);
            $payload = substr($input, $offset, $dataLength);
            if (strlen($payload) !== $dataLength) { throw new RuntimeException('Custom serialized payload is truncated.'); }
            $offset += $dataLength;
            if (substr($input, $offset, 1) !== '}') { throw new RuntimeException('Custom serialized terminator is invalid.'); }
            $offset++;
            return $match[0] . $className . '":' . $dataMatch[0] . $payload . '}';
        }
        if (preg_match('/^E:([0-9]+):"/', $remaining, $match)) {
            $offset += strlen($match[0]);
            $length = (int) $match[1];
            $payload = substr($input, $offset, $length);
            if (strlen($payload) !== $length) { throw new RuntimeException('Serialized enum is truncated.'); }
            $offset += $length;
            if (substr($input, $offset, 2) !== '";') { throw new RuntimeException('Serialized enum terminator is invalid.'); }
            $offset += 2;
            return $match[0] . $payload . '";';
        }
        throw new RuntimeException('Unsupported or malformed PHP serialized value.');
    }
}
