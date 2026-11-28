<?php

$models = [
    'ChamberBranch' => ['soft' => true, 'belongs' => true],
    'ChamberSetting' => ['soft' => false, 'belongs' => true],
    'ChamberMember' => ['soft' => false, 'belongs' => true],
    'UserInvitation' => ['soft' => false, 'belongs' => true],
    'Client' => ['soft' => true, 'belongs' => true],
    'Party' => ['soft' => true, 'belongs' => true],
    'MatterCategory' => ['soft' => false, 'belongs' => false, 'chamber_nullable' => true],
    'Matter' => ['soft' => true, 'belongs' => true],
    'MatterClient' => ['soft' => false, 'belongs' => true],
    'MatterParty' => ['soft' => false, 'belongs' => true],
    'MatterAssignment' => ['soft' => false, 'belongs' => true],
    'MatterNote' => ['soft' => true, 'belongs' => true],
    'MatterEvent' => ['soft' => false, 'belongs' => true],
    'ConflictCheck' => ['soft' => false, 'belongs' => true],
    'Court' => ['soft' => true, 'belongs' => true],
    'CourtComplex' => ['soft' => false, 'belongs' => true],
    'CourtCase' => ['soft' => true, 'belongs' => true],
    'CourtCaseParty' => ['soft' => false, 'belongs' => true],
    'CaseRelation' => ['soft' => false, 'belongs' => true],
    'Hearing' => ['soft' => true, 'belongs' => true],
    'HearingAssignment' => ['soft' => false, 'belongs' => true],
    'HearingOutcome' => ['soft' => false, 'belongs' => true],
    'CauseList' => ['soft' => false, 'belongs' => true],
    'CauseListEntry' => ['soft' => false, 'belongs' => true],
    'CourtOrder' => ['soft' => true, 'belongs' => true],
    'Task' => ['soft' => true, 'belongs' => true],
    'TaskChecklist' => ['soft' => false, 'belongs' => true],
    'TaskComment' => ['soft' => false, 'belongs' => true],
    'TaskAttachment' => ['soft' => false, 'belongs' => true],
    'LegalDeadline' => ['soft' => true, 'belongs' => true],
    'Document' => ['soft' => true, 'belongs' => true],
    'DocumentVersion' => ['soft' => false, 'belongs' => true],
    'DocumentShare' => ['soft' => false, 'belongs' => true],
    'DocumentTemplate' => ['soft' => false, 'belongs' => true],
    'GeneratedDocument' => ['soft' => false, 'belongs' => true],
    'PhysicalFile' => ['soft' => true, 'belongs' => true],
    'PhysicalFileMovement' => ['soft' => false, 'belongs' => true],
    'FeeAgreement' => ['soft' => true, 'belongs' => true],
    'FeeEntry' => ['soft' => false, 'belongs' => true],
    'Invoice' => ['soft' => true, 'belongs' => true],
    'InvoiceItem' => ['soft' => false, 'belongs' => true],
    'Payment' => ['soft' => false, 'belongs' => true],
    'PaymentAllocation' => ['soft' => false, 'belongs' => true],
    'MatterExpense' => ['soft' => false, 'belongs' => true],
    'FinancialAdjustment' => ['soft' => false, 'belongs' => true],
    'ClientMessage' => ['soft' => false, 'belongs' => true],
    'ClientUpdate' => ['soft' => false, 'belongs' => true],
    'ActivityLog' => ['soft' => false, 'belongs' => false, 'chamber_nullable' => true],
    'AuditLog' => ['soft' => false, 'belongs' => false, 'chamber_nullable' => true],
    'IntegrationConnection' => ['soft' => false, 'belongs' => true],
    'ExternalSyncRun' => ['soft' => false, 'belongs' => true],
    'ExternalSourceRecord' => ['soft' => false, 'belongs' => true],
];

$dir = dirname(__DIR__) . '/app/Models';

foreach ($models as $name => $config) {
    $uses = ["use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;", "use Illuminate\\Database\\Eloquent\\Model;"];
    $traits = ['HasFactory'];
    if ($config['soft'] ?? false) {
        $uses[] = 'use Illuminate\Database\Eloquent\SoftDeletes;';
        $traits[] = 'SoftDeletes';
    }
    if ($config['belongs'] ?? false) {
        $uses[] = 'use App\Models\Concerns\BelongsToChamber;';
        $traits[] = 'BelongsToChamber';
    }

    $table = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name)) . 's';
    if (str_ends_with($name, 'y')) {
        // skip
    }
    // Laravel default table names
    $customTables = [
        'ChamberBranch' => 'chamber_branches',
        'ChamberSetting' => 'chamber_settings',
        'ChamberMember' => 'chamber_members',
        'UserInvitation' => 'user_invitations',
        'MatterCategory' => 'matter_categories',
        'MatterClient' => 'matter_clients',
        'MatterParty' => 'matter_parties',
        'MatterAssignment' => 'matter_assignments',
        'MatterNote' => 'matter_notes',
        'MatterEvent' => 'matter_events',
        'ConflictCheck' => 'conflict_checks',
        'CourtComplex' => 'court_complexes',
        'CourtCase' => 'court_cases',
        'CourtCaseParty' => 'court_case_parties',
        'CaseRelation' => 'case_relations',
        'HearingAssignment' => 'hearing_assignments',
        'HearingOutcome' => 'hearing_outcomes',
        'CauseList' => 'cause_lists',
        'CauseListEntry' => 'cause_list_entries',
        'CourtOrder' => 'court_orders',
        'TaskChecklist' => 'task_checklists',
        'TaskComment' => 'task_comments',
        'TaskAttachment' => 'task_attachments',
        'LegalDeadline' => 'legal_deadlines',
        'DocumentVersion' => 'document_versions',
        'DocumentShare' => 'document_shares',
        'DocumentTemplate' => 'document_templates',
        'GeneratedDocument' => 'generated_documents',
        'PhysicalFile' => 'physical_files',
        'PhysicalFileMovement' => 'physical_file_movements',
        'FeeAgreement' => 'fee_agreements',
        'FeeEntry' => 'fee_entries',
        'InvoiceItem' => 'invoice_items',
        'PaymentAllocation' => 'payment_allocations',
        'MatterExpense' => 'matter_expenses',
        'FinancialAdjustment' => 'financial_adjustments',
        'ClientMessage' => 'client_messages',
        'ClientUpdate' => 'client_updates',
        'ActivityLog' => 'activity_logs',
        'AuditLog' => 'audit_logs',
        'IntegrationConnection' => 'integration_connections',
        'ExternalSyncRun' => 'external_sync_runs',
        'ExternalSourceRecord' => 'external_source_records',
    ];
    $tableLine = '';
    if (isset($customTables[$name])) {
        $tableLine = "\n    protected \$table = '{$customTables[$name]}';\n";
    }

    $fillable = "['chamber_id']";
    if ($config['chamber_nullable'] ?? false) {
        $fillable = "['chamber_id']";
    }

    $traitUses = implode("\n    use ", $traits);
    $useBlock = implode("\n", $uses);

    $content = <<<PHP
<?php

namespace App\Models;

{$useBlock}

class {$name} extends Model
{
    use {$traitUses};
{$tableLine}
    protected \$fillable = {$fillable};

    protected \$guarded = ['id'];
}

PHP;

    file_put_contents("{$dir}/{$name}.php", $content);
}

echo 'Generated ' . count($models) . " models.\n";