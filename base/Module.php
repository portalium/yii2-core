<?php
namespace portalium\base;

use Yii;
use yii\base\Application;
use yii\web\HttpException;
use portalium\site\models\Setting;

class Module extends \yii\base\Module
{
    /**
     * Font Awesome icon name (without the "fa-" prefix) shown next to the module, e.g. in the settings module list.
     */
    public static $icon = 'cog';

    public $apiRules = [];
    public $urlRules = [];

    public function init(): void
    {
        parent::init();

        $this->controllerNamespace = $this->controllerNamespace  . '\\' . Yii::$app->id;
        if(Yii::$app instanceof \portalium\web\Application)
            Yii::$app->language = (Yii::$app->session->get('lang') != "") ? Yii::$app->session->get('lang') : Setting::findOne(['name' => 'app::language'])->value ;

        if (Yii::$app->db->schema->getTableSchema(\portalium\site\Module::$tablePrefix . 'setting', true) !== null && $timezoneSetting = Setting::findOne(['name' => 'site::timezone'])) {
            if ($timezoneSetting !== null && !empty($timezoneSetting->value)) {
                Yii::$app->timeZone = $timezoneSetting->value;
            } else {
                Yii::$app->timeZone = 'UTC';
            }
        }

        static::moduleInit();
    }

    public static function moduleInit()
    {
    }

    public function portaliumBootstrap(Application $app)
    {
    }

    public function registerComponents()
    {
        return [];
    }

    public function registerEvents() {
    }

    public static function registerTranslation($prefix, $basePath, array $fileMap)
    {
        if (!isset(Yii::$app->i18n->translations[$prefix])) {
            Yii::$app->i18n->translations[$prefix] = [
                'class' => 'yii\i18n\PhpMessageSource',
                'basePath' => $basePath,
                'fileMap' => $fileMap,
            ];
        }
    }

    public static function coreT($category, $message, array $params = [], $language = null)
    {
        static::moduleInit();
        return Yii::t($category, $message, $params, $language);
    }
}
