<?php

namespace portalium\widgets;

class ListView extends \yii\widgets\ListView
{
    use PagerTrait;

    public function init(): void
    {
        parent::init();
        $this->initPager();
    }
}
