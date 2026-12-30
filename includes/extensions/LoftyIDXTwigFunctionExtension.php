<?php

namespace LoftyIDX\includes\extensions;

use LoftyIDX\includes\common\LoftyIDXHouseHelper;

defined('ABSPATH') || exit;

// extend twig custom functions
class LoftyIDXTwigFunctionExtension extends \Twig\Extension\AbstractExtension
{
    public function getFunctions()
    {
        return [
            new \Twig\TwigFunction('static', [$this, 'getStaticUrl']),
            // Resized listing photo for cards; see LoftyIDXHouseHelper::resizeImage().
            new \Twig\TwigFunction('lofty_img', [LoftyIDXHouseHelper::class, 'resizeImage']),
            new \Twig\TwigFunction('lofty_img_srcset', [LoftyIDXHouseHelper::class, 'imageSrcset']),
            new \Twig\TwigFunction('lofty_img_sizes', [$this, 'getCardImageSizes']),
        ];
    }

    public function getCardImageSizes($layout = 'card')
    {
        return $layout === 'feature'
            ? LoftyIDXHouseHelper::FEATURE_IMG_SIZES
            : LoftyIDXHouseHelper::CARD_IMG_SIZES;
    }

    public function getStaticUrl($path = '')
    {
        if(str_starts_with($path, 'http')){
          return $path;
        }
        return LOFTY_IDX_URL . ltrim($path, '/');
    }
}