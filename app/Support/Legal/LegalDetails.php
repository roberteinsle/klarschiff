<?php

namespace App\Support\Legal;

/**
 * Operator details for the Markdown templates in resources/views/legal. Values are escaped
 * for Markdown, so e.g. an asterisk in a company name does not start formatting. HTML is
 * escaped later when the Markdown is rendered (html_input => escape).
 */
final readonly class LegalDetails
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(private array $values) {}

    public function has(string $key): bool
    {
        return $this->raw($key) !== '';
    }

    public function raw(string $key): string
    {
        $value = $this->values[$key] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Escaped value; line breaks become Markdown line breaks.
     */
    public function get(string $key): string
    {
        return str_replace(["\r\n", "\n"], "\\\n", $this->escape($this->raw($key)));
    }

    private function escape(string $value): string
    {
        return (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', $value);
    }

    /**
     * Several values below each other (Markdown line breaks); empty ones are skipped.
     */
    public function lines(string ...$keys): string
    {
        return implode("\\\n", array_map($this->get(...), array_values(array_filter($keys, $this->has(...)))));
    }

    /**
     * The operator's own Markdown text, unchanged. HTML in it is escaped when rendering.
     */
    public function markdown(string $key): string
    {
        return str_replace("\r\n", "\n", $this->raw($key));
    }

    /**
     * Phone number in international format as a Markdown link (tel:), calling code from the country field.
     */
    public function phone(string $key = 'phone'): string
    {
        $international = Phone::international($this->raw($key), $this->raw('country'));

        return $international === null ? '' : '['.$this->escape($international).']('.Phone::uri($international).')';
    }

    /**
     * E-mail address as a Markdown link (mailto:).
     */
    public function email(string $key = 'email'): string
    {
        $email = $this->raw($key);

        if ($email === '') {
            return '';
        }

        return '['.$this->escape($email).'](<mailto:'.str_replace(['<', '>', ' '], '', $email).'>)';
    }

    public function bool(string $key): bool
    {
        return (bool) ($this->values[$key] ?? false);
    }
}
