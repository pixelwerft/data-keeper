<?php

namespace pixelwerft\datakeeper\controllers;

use Craft;
use craft\helpers\Queue;
use craft\web\Controller;
use pixelwerft\datakeeper\DataKeeper;
use pixelwerft\datakeeper\helpers\Snapshot;
use pixelwerft\datakeeper\jobs\RunJob;
use yii\web\Response;

/**
 * The cleanup page: what every retention rule would remove, and starting a run in the background.
 */
class CleanupController extends Controller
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
     * What the rules would remove now. The moment of the numbers goes along with the form (signed), so the run counts
     * the age limits back from it and removes only what was counted here.
     */
    public function actionIndex(): Response
    {
        $plugin = DataKeeper::$plugin;
        $asOf = time();
        $previews = $plugin->cleanup->previews(Snapshot::at($asOf, $asOf));
        $enabled = array_filter($previews, fn($p) => $p['rule']->enabled());

        return $this->renderTemplate('data-keeper/cleanup', [
            'previews' => $previews,
            'enabledCount' => count($enabled),
            'wouldRemove' => array_sum(array_map(fn($p) => $p['preview']['count'], $enabled)),
            'retentions' => array_map(fn($p) => $p['rule']->retention(), $enabled),
            'runs' => array_slice($plugin->cleanup->runs(), 0, 10),
            'isAdmin' => Craft::$app->getUser()->getIsAdmin(),
            'asOf' => (string)$asOf,
        ]);
    }

    /**
     * Starts the cleanup in the queue (never inline: removing thousands of versions takes longer than a web request).
     * Only the rules that are switched on are run; the confirmed count guards against the data having changed since
     * the page was shown. Counted from the moment of the page, the numbers can only have gone down (something was
     * changed or removed in the meantime); only more than was shown stops the run.
     */
    public function actionRun(): Response
    {
        $this->requirePostRequest();
        $confirmed = (int)$this->request->getRequiredBodyParam('confirmedCount');
        $signed = $this->request->getValidatedBodyParam('asOf');
        $asOf = Snapshot::at($signed !== null && ctype_digit($signed) ? (int)$signed : null, time());
        $plugin = DataKeeper::$plugin;
        $current = 0;
        $perRule = [];
        foreach ($plugin->cleanup->previews($asOf) as $id => $item) {
            if ($item['rule']->enabled()) {
                $current += $item['preview']['count'];
                $perRule[$id] = $item['preview']['count'];
            }
        }
        if (Snapshot::changed($current, $confirmed, $asOf !== null)) {
            $this->setFailFlash(DataKeeper::t('The numbers changed in the meantime. Please check them again.'));
            return $this->redirect('data-keeper/cleanup');
        }
        if ($current === 0) {
            Craft::$app->getSession()->setNotice(DataKeeper::t('Nothing to remove.'));
            return $this->redirect('data-keeper/cleanup');
        }

        Queue::push(new RunJob(['apply' => true, 'source' => 'cp', 'confirmed' => $perRule, 'asOf' => $asOf?->getTimestamp()]));
        $this->setSuccessFlash(DataKeeper::t('The cleanup was queued. It runs in the background; the result appears below and in the overview.'));
        return $this->redirect('data-keeper/cleanup');
    }
}
