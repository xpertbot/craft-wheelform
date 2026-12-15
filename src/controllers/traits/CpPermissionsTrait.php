<?php
namespace wheelform\controllers\traits;

use Craft;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Permission checks shared by the control panel controllers.
 *
 * Craft only checks the "accessCp" permission on control panel requests,
 * a site action URL (/actions/wheelform/...) only needs a logged in user.
 */
trait CpPermissionsTrait
{
    /**
     * Every action needs a control panel request, so Craft also checks the "accessCp" permission
     * @param \yii\base\Action $action
     * @return bool
     * @throws BadRequestHttpException
     */
    public function beforeAction($action): bool
    {
        $this->requireCpRequest();

        return parent::beforeAction($action);
    }

    /**
     * Check user can view entries of all forms or of this form
     * @param int $formId
     * @return void
     * @throws ForbiddenHttpException
     */
    protected function requireViewEntriesPermission(int $formId): void
    {
        $this->requireFormPermission('wheelform_view_all_forms_entries', 'wheelform_view_entries_' . $formId);
    }

    /**
     * Check user can change settings of all forms or of this form
     * @param int $formId
     * @return void
     * @throws ForbiddenHttpException
     */
    protected function requireChangeSettingsPermission(int $formId): void
    {
        $this->requireFormPermission('wheelform_change_all_forms_settings', 'wheelform_change_settings_' . $formId);
    }

    /**
     * Exports are saved in the temp folder, remember them so only the user who created them can download them
     * @param string $file File name with extension
     * @return void
     */
    protected function rememberDownload(string $file): void
    {
        $session = Craft::$app->getSession();
        $downloads = $session->get('wheelform_downloads', []);
        $downloads[] = $file;

        $session->set('wheelform_downloads', array_slice($downloads, -20));
    }

    /**
     * Send an export file, if it was created by the current user
     * @param string $file File name with extension
     * @return Response
     * @throws NotFoundHttpException
     */
    protected function sendDownload(string $file): Response
    {
        $downloads = Craft::$app->getSession()->get('wheelform_downloads', []);
        $filePath = Craft::$app->getPath()->getTempPath() . DIRECTORY_SEPARATOR . $file;

        if (! in_array($file, $downloads, true) || ! is_file($filePath)) {
            throw new NotFoundHttpException(Craft::t('wheelform', 'Invalid file name: {filename}', [
                'filename' => $file
            ]));
        }

        return Craft::$app->getResponse()->sendFile($filePath);
    }

    /**
     * @param string $allFormsPermission
     * @param string $formPermission
     * @return void
     * @throws ForbiddenHttpException
     */
    private function requireFormPermission(string $allFormsPermission, string $formPermission): void
    {
        $user = Craft::$app->getUser();

        if (! $user->checkPermission($allFormsPermission) && ! $user->checkPermission($formPermission)) {
            throw new ForbiddenHttpException('User is not permitted to perform this action');
        }
    }
}
