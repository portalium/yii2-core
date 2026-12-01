<?php

namespace portalium\traits;

use Yii;
use yii\web\ForbiddenHttpException;

/**
 * Kayıt bazlı üç katmanlı erişim (CLAUDE.md "3-Level Access Control"): global izin, sahiplik
 * (<izin>Own + model) ve çalışma alanı rolü (workspace->can + model). Model her zaman verilir;
 * workspace->can model olmadan kiracı ayrımı yapmaz.
 *
 * REST controller'larında miras alınan view/update/delete için checkAccess içinden kullanılır.
 */
trait RecordAccessTrait
{
    /**
     * @param string $module     çalışma alanı rolünün modülü (ör. 'app')
     * @param string $permission temel izin (ör. 'appWebDefaultView')
     * @param object $model      kaydın kendisi ya da id_workspace taşıyan üst kaydı
     */
    protected function canOnRecord($module, $permission, $model)
    {
        if ($model === null) {
            return false;
        }
        return Yii::$app->user->can($permission)
            || Yii::$app->user->can($permission . 'Own', ['model' => $model])
            || (Yii::$app->has('workspace') && Yii::$app->workspace->can($module, $permission, ['model' => $model]));
    }

    protected function requireRecordAccess($module, $permission, $model)
    {
        if (!$this->canOnRecord($module, $permission, $model)) {
            throw new ForbiddenHttpException(Yii::t('yii', 'You are not allowed to perform this action.'));
        }
    }

    /**
     * İstek gövdesindeki alanları sunucu değerleriyle ezer (ör. oluşturmada id_workspace, id_user).
     */
    protected function forceBodyParams(array $values)
    {
        $request = Yii::$app->request;
        $request->setBodyParams(array_merge((array) $request->getBodyParams(), $values));
    }

    /**
     * İstek gövdesinden alanları çıkarır (ör. güncellemede kaydın kiracısını değiştiren alanlar).
     */
    protected function stripBodyParams(array $keys)
    {
        $request = Yii::$app->request;
        $request->setBodyParams(array_diff_key((array) $request->getBodyParams(), array_flip($keys)));
    }
}
