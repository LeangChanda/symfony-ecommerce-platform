<?php

namespace AppBundle\Service;

use AppBundle\Util\Money;

class PricingCalculator
{
    const DEFAULT_METHOD = 'standard';

    private $orderDiscountThreshold;
    private $orderDiscountPercent;
    private $freeShippingThreshold;
    private $shippingMethods;

    /**
     * @param array $shippingMethods key => ['label' => string, 'price' => '3.00', 'free_over_threshold' => bool];
     *                               must contain the key "standard"
     */
    public function __construct($orderDiscountThreshold, $orderDiscountPercent, $freeShippingThreshold, array $shippingMethods)
    {
        $this->orderDiscountThreshold = $orderDiscountThreshold;
        $this->orderDiscountPercent = $orderDiscountPercent;
        $this->freeShippingThreshold = $freeShippingThreshold;
        $this->shippingMethods = $shippingMethods;
    }

    public function getShippingMethods()
    {
        return $this->shippingMethods;
    }

    /**
     * @param array  $lines          each: ['quantity' => int, 'regular_price' => '30.00', 'unit_price' => '25.00']
     * @param string $shippingMethod key of a configured shipping method
     *
     * @return array all amounts are decimal strings such as "12.50"
     */
    public function calculate(array $lines, $shippingMethod = self::DEFAULT_METHOD)
    {
        $itemCount = 0;
        $regular = 0;
        $subtotal = 0;

        foreach ($lines as $line) {
            $quantity = (int) $line['quantity'];
            $itemCount += $quantity;
            $regular += Money::toCents($line['regular_price']) * $quantity;
            $subtotal += Money::toCents($line['unit_price']) * $quantity;
        }

        $saleSavings = max(0, $regular - $subtotal);

        // Order discount: a percentage of the subtotal once it reaches the threshold.
        $percent = (float) $this->orderDiscountPercent;
        $discountThreshold = Money::toCents($this->orderDiscountThreshold);
        $discount = 0;
        $amountToDiscount = 0;

        if ($itemCount > 0 && $percent > 0) {
            if ($subtotal >= $discountThreshold) {
                $discount = (int) round($subtotal * $percent / 100);
            } else {
                $amountToDiscount = $discountThreshold - $subtotal;
            }
        }

        $afterDiscount = $subtotal - $discount;

        // Shipping: the method's price, free above the threshold where the method allows it.
        $key = isset($this->shippingMethods[$shippingMethod]) ? $shippingMethod : self::DEFAULT_METHOD;
        $method = $this->shippingMethods[$key];
        $freeThreshold = Money::toCents($this->freeShippingThreshold);
        $shipping = 0;
        $amountToFreeShipping = 0;

        if ($itemCount > 0) {
            $shipping = Money::toCents($method['price']);

            if (!empty($method['free_over_threshold'])) {
                if ($afterDiscount >= $freeThreshold) {
                    $shipping = 0;
                } else {
                    $amountToFreeShipping = $freeThreshold - $afterDiscount;
                }
            }
        }

        return [
            'item_count' => $itemCount,
            'regular_subtotal' => Money::format($regular),
            'sale_savings' => Money::format($saleSavings),
            'subtotal' => Money::format($subtotal),
            'discount_percent' => $percent,
            'order_discount' => Money::format($discount),
            'amount_to_discount' => Money::format($amountToDiscount),
            'shipping_method' => $key,
            'shipping_label' => $method['label'],
            'shipping_fee' => Money::format($shipping),
            'amount_to_free_shipping' => Money::format($amountToFreeShipping),
            'total' => Money::format($afterDiscount + $shipping),
            'total_savings' => Money::format($saleSavings + $discount),
        ];
    }
}