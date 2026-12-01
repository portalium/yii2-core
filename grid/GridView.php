<?php

namespace portalium\grid;

use portalium\widgets\PagerTrait;

class GridView extends \yii\grid\GridView
{
    use PagerTrait;

    public function init(): void
    {
        parent::init();
        $this->initPager();
    }
}
