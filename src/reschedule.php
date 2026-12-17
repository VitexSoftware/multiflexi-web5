<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi\Ui;

require_once './init.php';
WebPage::singleton()->onlyForLogged();

$jobID = WebPage::singleton()->getRequestValue('job_id', 'int');
$jobber = new \MultiFlexi\Job($jobID);

if (!$jobber->getMyKey()) {
    WebPage::singleton()->addStatusMessage(_('Job not found'), 'error');
    WebPage::singleton()->redirect('main.php');
}

// Enforce access control - user must have access to the job's company
\MultiFlexi\Security\CompanyAccessControl::enforceJobAccess($jobID);

$runTemplate = new \MultiFlexi\RunTemplate($jobber->getDataValue('runtemplate_id'));
$appInfo = $runTemplate->getAppInfo();
$rescheduleCompany = new \MultiFlexi\Company($appInfo['company_id']);
$rescheduleApp = new \MultiFlexi\Application($appInfo['app_id']);

WebPage::singleton()->setBreadcrumb([
    _('Company').': '.$rescheduleCompany->getRecordName() => $rescheduleCompany->getLink(),
    _('Application').': '.$rescheduleApp->getRecordName() => $rescheduleApp->getLink(),
    _('RunTemplate').': '.$runTemplate->getRecordName() => $runTemplate->getLink(),
    _('Re-schedule Job') => '',
]);
WebPage::singleton()->addItem(new PageTop(_('Re-schedule Orphaned Job')));

// Check if job has already started
// A job given up because of an unavailable credential never ran and may be re-run
$blocked = $jobber->isBlockedNeverExecuted();

if ($jobber->getDataValue('begin') && !$blocked) {
    WebPage::singleton()->container->addItem(new \Ease\TWB5\Alert('warning', _('This job has already been executed and cannot be re-scheduled.')));
    WebPage::singleton()->container->addItem(new \Ease\TWB5\LinkButton('job.php?id='.$jobID, _('Back to Job'), 'info'));
    WebPage::singleton()->addItem(new PageBottom());
    WebPage::singleton()->draw();

    exit;
}

// Check if job is already scheduled
if ($jobber->isScheduled()) {
    WebPage::singleton()->container->addItem(new \Ease\TWB5\Alert('info', _('This job is already scheduled in the queue.')));
    $scheduleInfo = $jobber->scheduledJobInfo();

    if (!empty($scheduleInfo)) {
        $scheduleData = $scheduleInfo[0];
        $scheduledTime = new \DateTime($scheduleData['after'] ?? $scheduleData['scheduled'], \MultiFlexi\DateTimeHelper::getConfiguredTimezone());
        WebPage::singleton()->container->addItem(new \Ease\Html\DivTag(_('Scheduled for: ').$scheduledTime->format('Y-m-d H:i:s')));
    }

    WebPage::singleton()->container->addItem(new \Ease\TWB5\LinkButton('job.php?id='.$jobID, _('Back to Job'), 'info'));
    WebPage::singleton()->addItem(new PageBottom());
    WebPage::singleton()->draw();

    exit;
}

// Job is orphaned - allow re-scheduling
$when = WebPage::getRequestValue('when');

if (WebPage::isPosted() || $when === 'now') {
    $scheduledTime = $when ? new \DateTime($when, \MultiFlexi\DateTimeHelper::getConfiguredTimezone()) : \MultiFlexi\DateTimeHelper::createDateTime();

    try {
        if ($blocked) {
            $jobber->resetForRerun();
        }

        // Re-schedule the job by creating a new schedule entry
        $scheduleId = $jobber->scheduleJobRun($scheduledTime);

        WebPage::singleton()->addStatusMessage(
            sprintf(_('Job #%d has been re-scheduled for %s'), $jobID, $scheduledTime->format('Y-m-d H:i:s')),
            'success',
        );

        WebPage::singleton()->container->addItem(new \Ease\TWB5\Alert('success', [
            new \Ease\Html\H3Tag(_('Job Successfully Re-scheduled')),
            new \Ease\Html\PTag(sprintf(_('Job #%d will be executed at %s'), $jobID, $scheduledTime->format('Y-m-d H:i:s'))),
            new \Ease\Html\PTag(sprintf(_('Schedule ID: %d'), $scheduleId)),
        ]));

        WebPage::singleton()->container->addItem(new \Ease\TWB5\LinkButton('job.php?id='.$jobID, _('Back to Job'), 'info btn-lg'));
        WebPage::singleton()->container->addItem(new \Ease\TWB5\LinkButton('queue.php', _('View Queue'), 'primary btn-lg'));
    } catch (\Exception $e) {
        WebPage::singleton()->addStatusMessage(
            sprintf(_('Failed to re-schedule job: %s'), $e->getMessage()),
            'error',
        );

        WebPage::singleton()->container->addItem(new \Ease\TWB5\Alert('danger', [
            new \Ease\Html\H3Tag(_('Re-scheduling Failed')),
            new \Ease\Html\PTag($e->getMessage()),
        ]));
    }
} else {
    // Show re-schedule form
    $panel = new \Ease\TWB5\Panel(_('Re-schedule Orphaned Job'), 'warning');

    $panel->addItem(new \Ease\TWB5\Alert('warning', [
        '<i class="fas fa-triangle-exclamation"></i> ',
        $blocked
            ? sprintf(_('This job was never executed: %s. It will run with its original environment.'), htmlspecialchars((string) $jobber->getDataValue('block_reason')))
            : _('This job has not been executed yet and does not have its place in the execution queue. This can happen when the schedule queue is manually cleared or due to system errors.'),
    ]));

    $infoDiv = new \Ease\Html\DivTag();
    $infoDiv->addItem(new \Ease\Html\DivTag([new \Ease\Html\StrongTag(_('Job ID: ')), $jobID]));
    $infoDiv->addItem(new \Ease\Html\DivTag([new \Ease\Html\StrongTag(_('Application: ')), $appInfo['app_name']]));
    $infoDiv->addItem(new \Ease\Html\DivTag([new \Ease\Html\StrongTag(_('RunTemplate: ')), $runTemplate->getRecordName()]));
    $infoDiv->addItem(new \Ease\Html\DivTag([new \Ease\Html\StrongTag(_('Original Schedule: ')), $jobber->getDataValue('schedule')]));
    $panel->addItem($infoDiv);

    $form = new \MultiFlexi\Ui\SecureForm(['method' => 'POST', 'action' => 'reschedule.php']);
    $form->addItem(new \Ease\Html\InputHiddenTag('job_id', $jobID));

    $form->addItem(new \Ease\TWB5\FormGroup(
        _('Schedule Time'),
        new \Ease\Html\InputDateTimeTag('when', date('Y-m-d H:i', strtotime('+5 minutes')), ['class' => 'form-control']),
    ));

    $buttonRow = new \Ease\TWB5\Row();
    $buttonRow->addColumn(6, new \Ease\TWB5\SubmitButton('⏰ '._('Re-schedule Now'), 'primary w-100 btn-lg'));
    $buttonRow->addColumn(6, new \Ease\TWB5\LinkButton('job.php?id='.$jobID, _('Cancel'), 'secondary w-100 btn-lg'));
    $form->addItem($buttonRow);

    $panel->addItem($form);

    $quickButtons = new \Ease\TWB5\Row();
    $quickButtons->addColumn(4, new \Ease\TWB5\LinkButton('reschedule.php?job_id='.$jobID.'&when=now', '<i class="fas fa-bolt"></i> '._('Schedule Immediately'), 'success w-100'));
    $quickButtons->addColumn(4, new \Ease\TWB5\LinkButton('reschedule.php?job_id='.$jobID.'&when='.date('Y-m-d H:i:s', strtotime('+1 hour')), '<i class="fas fa-clock"></i> '._('Schedule in 1 Hour'), 'info w-100'));
    $quickButtons->addColumn(4, new \Ease\TWB5\LinkButton('reschedule.php?job_id='.$jobID.'&when='.date('Y-m-d H:i:s', strtotime('+1 day')), '<i class="fas fa-calendar-days"></i> '._('Schedule Tomorrow'), 'info w-100'));

    WebPage::singleton()->container->addItem(new CompanyPanel(
        new \MultiFlexi\Company($appInfo['company_id']),
        [$panel, $quickButtons],
    ));
}

WebPage::singleton()->addItem(new PageBottom());
WebPage::singleton()->draw();
