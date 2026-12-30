<?php
function productValidationError($name, $categoryId, $supplierId, $quantity, $costText, $cost, $sellingText, $selling)
{
    if ($name === '') return 'Product name is required.';
    if (strlen($name) > 100) return 'Product name must be 100 characters or fewer.';
    if ($categoryId < 1) return 'Choose a category.';
    if ($supplierId < 1) return 'Choose a supplier.';
    if ($quantity === false || $quantity === null) return 'Enter a valid whole-number quantity.';
    if ($quantity < 1) return 'Quantity must be at least 1.';
    $money = '/^\d{1,8}(?:\.\d{1,2})?$/';
    if (!preg_match($money, $costText) || $cost === false) return 'Enter a valid cost with no more than two decimal places.';
    if ($cost < 0) return 'Cost cannot be negative.';
    if (!preg_match($money, $sellingText) || $selling === false) return 'Enter a valid selling price with no more than two decimal places.';
    if ($selling < 0) return 'Selling price cannot be negative.';
    if ($selling < $cost) return 'Selling price cannot be lower than the product cost.';
    return '';
}
