<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvoiceMasterComboboxArrowTest extends TestCase
{
    public function test_arrow_down_walks_the_open_suggestion_list_before_opening_product_search(): void
    {
        $script = file_get_contents(public_path('js/pharmacy/invoice-master-combobox.js'));

        $this->assertNotFalse($script);

        // While suggestions are showing, ArrowDown has to move the highlight. Product
        // search may only take over when the list is closed, otherwise typing a letter
        // and pressing Down never reaches the medicine.
        $this->assertStringContainsString('var hasOpenList = !list.hidden', $script);
        $this->assertStringContainsString("&& typeof wrap._onMedicineArrowDown === 'function'", $script);

        $arrowBlockStart = strpos($script, "if (e.key === 'ArrowDown') {");
        $this->assertNotFalse($arrowBlockStart);

        $arrowBlock = substr($script, $arrowBlockStart, 900);

        $guardPosition = strpos($arrowBlock, '!hasOpenList');
        $wizardPosition = strpos($arrowBlock, 'wrap._onMedicineArrowDown(e)');

        $this->assertNotFalse($guardPosition, 'ArrowDown no longer checks whether the list is open.');
        $this->assertNotFalse($wizardPosition, 'Product search is no longer reachable from ArrowDown.');
        $this->assertLessThan(
            $wizardPosition,
            $guardPosition,
            'Product search must only open when the suggestion list is closed.'
        );
    }

    public function test_space_discards_a_multi_word_product_while_the_list_is_open(): void
    {
        $script = file_get_contents(public_path('js/pharmacy/invoice-master-combobox.js'));

        $this->assertNotFalse($script);

        // "ars iod" + Space: close the list, drop the product from the line, keep the
        // caret in the Product field. Single-word typing keeps its space.
        $this->assertStringContainsString("if (e.key === ' ')", $script);
        $this->assertStringContainsString("spaceTyped.indexOf(' ') !== -1", $script);
        $this->assertStringContainsString("select.classList.contains('js-line-medicine')", $script);
        $this->assertStringContainsString('hideSuggestions(wrap);', $script);
        $this->assertStringContainsString("select.dispatchEvent(new Event('change', { bubbles: true }));", $script);
        $this->assertStringContainsString('syncSearchFromSelect(wrap);', $script);
        $this->assertStringContainsString('search.focus();', $script);
    }
}
