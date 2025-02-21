<?php

namespace LoftyIDX\includes\pages;
use LoftyIDX\includes\common\LoftyIDXListingHelper;
use LoftyIDX\includes\LoftyIDX;

defined('ABSPATH') || exit;

class LoftyIDXProfilePage extends LoftyIDXPage
{
    public function getContextData() {
        $is_compliance = LoftyIDXListingHelper::get_is_mls_compliance();
        $mls_list = LoftyIDXListingHelper::get_mls_info($is_compliance);
        $id_list = array_column($mls_list, 'id');
        $data = wp_json_encode([
            'mls_list' => $id_list,
        ]);
        return [
            'moduleId'=> $this->moduleId,
            'mls_list'=> $mls_list,
            'data'=> $data
        ];
    }
}