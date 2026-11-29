<?php

namespace Tests\Feature;

use App\Support\FormDefinition;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Keeps the HTML forms and config/forms.php in step. */
class FormMarkupTest extends TestCase
{
    public static function forms(): array
    {
        return [['contact.html', 'statement-review'], ['payroll-quote.html', 'payroll-quote']];
    }

    #[DataProvider('forms')]
    public function test_html_fields_match_config(string $page, string $key): void
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.file_get_contents(public_path($page)));
        $x = new DOMXPath($doc);
        $form = $x->query('//form[@data-gpt-form]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame("/forms/$key", $form->getAttribute('action'));

        $def = FormDefinition::find($key);
        foreach ($def->fields() as $name => $field) {
            $nodes = $x->query(".//*[@name='$name']", $form);
            $this->assertGreaterThan(0, $nodes->length, "$page is missing a field named $name");
            $el = $nodes->item(0);

            if ($field['type'] !== 'radio') {
                $this->assertTrue($el->hasAttribute('id'), "$name needs an id");
                $label = $x->query("//label[@for='{$el->getAttribute('id')}']")->item(0);
                $this->assertNotNull($label, "$name needs a label");
                $this->assertSame($field['label'], trim(rtrim(trim($label->textContent), '*')), "label of $name");
                $this->assertSame($field['required'], $el->hasAttribute('required'), "required on $name");
            }

            if ($field['type'] === 'select') {
                $values = [];
                foreach ($x->query('.//option', $el) as $opt) {
                    $values[] = $opt->hasAttribute('value') ? $opt->getAttribute('value') : $opt->textContent;
                }
                $this->assertSame(array_map('strval', array_keys($field['options'])), $values, "options of $name");
            }

            if ($field['type'] === 'radio') {
                $values = [];
                foreach ($nodes as $n) {
                    $values[] = $n->getAttribute('value');
                }
                $this->assertSame(array_keys($field['options']), $values);
            }
        }

        $this->assertSame(1, $x->query(".//input[@name='website']", $form)->length, 'honeypot');
        $this->assertSame(1, $x->query('.//button[@type="submit"]', $form)->length);
        $this->assertSame(1, $x->query('.//*[@data-form-alert]', $form)->length);
    }
}
