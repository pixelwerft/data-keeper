<?php

namespace pixelwerft\datakeeper\controllers;

use Craft;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use pixelwerft\datakeeper\DataKeeper;
use pixelwerft\datakeeper\helpers\Picked;
use pixelwerft\datakeeper\helpers\Snapshot;
use pixelwerft\datakeeper\maintenance\Action;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The actions of the key figure cards: a page that says what an action would do, and starting it in the background
 * after it was confirmed.
 */
class MaintenanceController extends Controller
{
    protected array|bool|int $allowAnonymous = false;

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        // the section itself first: the cleanup permission alone does not open its pages
        $this->requirePermission(DataKeeper::PERMISSION_ACCESS);
        $this->requirePermission(DataKeeper::PERMISSION_CLEANUP);
        return true;
    }

    /**
     * What the action would do right now. Nothing is changed by opening the page. For an action that
     * {@see Action::snapshots()}, the moment of the numbers goes along with the form (signed), so the run removes
     * only what was counted here.
     */
    public function actionIndex(string $id): Response
    {
        $action = $this->find($id);
        $asOf = $action->snapshots() ? time() : null;
        $action->asOf(Snapshot::at($asOf, time()));
        return $this->renderTemplate('data-keeper/action', [
            'action' => $action,
            'preview' => $action->preview(),
            'asOf' => $asOf !== null ? (string)$asOf : null,
        ]);
    }

    /**
     * Starts the action in the queue (never inline: emptying a big trash or rebuilding the tables takes longer than a
     * web request). For an action that removes data, the confirmed count guards against the data having changed
     * since the page was shown: an action that looks at the moment of the page ({@see Action::snapshots()}) is
     * stopped only if it would now remove more than was shown, any other as soon as the numbers differ.
     */
    public function actionRun(): Response
    {
        $this->requirePostRequest();
        $action = $this->find((string)$this->request->getRequiredBodyParam('id'));
        $confirmed = (int)$this->request->getRequiredBodyParam('confirmedCount');
        $asOf = $action->snapshots() ? Snapshot::at(self::signedTimestamp($this->request->getValidatedBodyParam('asOf')), time()) : null;
        $action->asOf($asOf);
        $current = $action->preview()['count'];
        $page = 'data-keeper/action/' . $action->id();

        if ($current === 0) {
            Craft::$app->getSession()->setNotice(DataKeeper::t('Nothing to do.'));
            return $this->redirect($page);
        }
        if ($action->permanent() && Snapshot::changed($current, $confirmed, $asOf !== null)) {
            $this->setFailFlash(DataKeeper::t('The numbers changed in the meantime. Please check them again.'));
            return $this->redirect($page);
        }

        $maintenance = DataKeeper::$plugin->maintenance;
        if ($maintenance->isPending($action->id())) {
            Craft::$app->getSession()->setNotice(DataKeeper::t('«{action}» is already running.', ['action' => $action->label()]));
            return $this->redirect('data-keeper');
        }

        $maintenance->queue($action->id(), $action->permanent() ? $confirmed : null, asOf: $asOf?->getTimestamp());
        $this->setSuccessFlash(DataKeeper::t('«{action}» was started. It runs in the background; the overview shows where it stands.', ['action' => $action->label()]));
        return $this->redirect('data-keeper');
    }

    /** The files in the backup folder, each with a button that deletes it. */
    public function actionBackups(): Response
    {
        $folder = (string)Craft::$app->getPath()->getDbBackupPath(false);
        $root = rtrim((string)Craft::getAlias('@root'), '/') . '/';
        return $this->renderTemplate('data-keeper/backups', [
            'files' => DataKeeper::$plugin->maintenance->backupFiles(),
            'folder' => str_starts_with($folder, $root) ? substr($folder, strlen($root)) : $folder,
        ]);
    }

    /**
     * Deletes backup files (the browser asked «really?» before) – the one whose button was clicked, or all that were
     * ticked – and shows the list again.
     */
    public function actionDeleteBackups(): Response
    {
        $this->requirePostRequest();
        $deleted = DataKeeper::$plugin->maintenance->deleteBackups(Picked::from($this->request, 'file'));
        if ($deleted > 0) {
            $this->setSuccessFlash(DataKeeper::t('{n, plural, one{# backup file was} other{# backup files were}} deleted.', ['n' => $deleted]));
        } else {
            $this->setFailFlash(DataKeeper::t('Nothing was deleted.'));
        }
        // back to the overview with the list open again, so the next files can go at once
        return $this->redirect(UrlHelper::cpUrl('data-keeper', ['open' => 'backups']));
    }

    /** The Unix timestamp of a signed form field (see {@see actionIndex()}), or null if there is none. */
    private static function signedTimestamp(?string $value): ?int
    {
        return $value !== null && ctype_digit($value) ? (int)$value : null;
    }

    private function find(string $id): Action
    {
        $action = DataKeeper::$plugin->maintenance->action($id);
        if ($action === null) {
            throw new NotFoundHttpException('Action not found.');
        }
        return $action;
    }
}
