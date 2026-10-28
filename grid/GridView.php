<?php

namespace portalium\grid;

use portalium\widgets\PagerTrait;

class GridView extends \yii\grid\GridView
{
    use PagerTrait;

    public function init()
    {
        parent::init();
        $this->initPager();
    }
}
