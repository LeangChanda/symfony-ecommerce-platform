<?php

namespace AppBundle\Util;

class Slugger
{
    /**
     * "Phones & Tablets" becomes "phones-tablets". Needs the intl extension
     * (enabled in Phase 1) to turn other alphabets into plain letters.
     */
    public function slugify($text, $maxLength = 130)
    {
        $text = trim((string) $text);

        if (function_exists('transliterator_transliterate')) {
            $converted = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
            $text = false === $converted ? mb_strtolower($text) : $converted;
        } else {
            $text = mb_strtolower($text);
        }

        $text = trim(preg_replace('/[^a-z0-9]+/', '-', $text), '-');
        $text = trim(substr($text, 0, $maxLength), '-');

        return '' !== $text ? $text : 'item';
    }
}