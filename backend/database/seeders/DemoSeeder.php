<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\CauseList;
use App\Models\CauseListEntry;
use App\Models\Chamber;
use App\Models\ChamberMember;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtCase;
use App\Models\ClientMessage;
use App\Models\ClientUpdate;
use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\DocumentTemplate;
use App\Models\DocumentVersion;
use App\Models\FeeEntry;
use App\Models\PortalMatterAccess;
use App\Models\Hearing;
use App\Models\LegalDeadline;
use App\Models\Matter;
use App\Models\MatterCategory;
use App\Models\MatterEvent;
use App\Models\MatterParty;
use App\Models\Party;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DEVELOPMENT / DEMO DATA ONLY — fictional Indian names, numbers, and CNR-style values.
 * Do not use in production or treat as real party or court records.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'DemoSeeder is blocked in production (APP_ENV=production). --force cannot bypass this guard.'
            );
        }

        $chamber = Chamber::create([
            'name' => 'Kumar & Associates',
            'slug' => 'kumar-associates',
            'email' => 'office@kumarassociates.test',
            'phone' => '+91-9876543210',
            'address' => '12, Bar Association Road',
            'city' => 'Bengaluru',
            'state' => 'Karnataka',
            'pin_code' => '560001',
            'country' => 'India',
            'bar_registration' => 'KA/ADV/2010/12345',
            'is_active' => true,
        ]);

        $ravi = User::create([
            'name' => 'Ravi Kumar',
            'email' => 'ravi@advocatesuite.test',
            'password' => 'Password@123',
            'designation' => 'Senior Advocate',
            'phone' => '+91-9000000001',
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $ravi->assignRole('chamber_owner');

        $junior = User::create([
            'name' => 'Priya Nair',
            'email' => 'priya@advocatesuite.test',
            'password' => 'Password@123',
            'designation' => 'Junior Advocate',
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $junior->assignRole('junior_advocate');

        $clerk = User::create([
            'name' => 'Suresh Menon',
            'email' => 'clerk@advocatesuite.test',
            'password' => 'Password@123',
            'designation' => 'Chamber Clerk',
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $clerk->assignRole('clerk');

        $chamber->update(['primary_advocate_user_id' => $ravi->id]);

        foreach ([$ravi, $junior, $clerk] as $member) {
            ChamberMember::create([
                'chamber_id' => $chamber->id,
                'user_id' => $member->id,
                'designation' => $member->designation,
                'is_owner' => $member->id === $ravi->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);
        }

        $categories = collect([
            ['Civil Litigation', 'civil-litigation'],
            ['Criminal Defence', 'criminal-defence'],
            ['Corporate Advisory', 'corporate-advisory'],
            ['Family Law', 'family-law'],
            ['Property & Real Estate', 'property-real-estate'],
        ])->map(fn ($pair) => MatterCategory::create([
            'chamber_id' => $chamber->id,
            'name' => $pair[0],
            'slug' => $pair[1],
            'is_active' => true,
        ]));

        $clientProfiles = [
            ['Arjun Mehta', 'individual', 'Mumbai', 'Maharashtra'],
            ['Lakshmi Traders LLP', 'company', 'Bengaluru', 'Karnataka'],
            ['Vikram Singh Rathore', 'individual', 'Jaipur', 'Rajasthan'],
            ['Nila Homes Pvt Ltd', 'company', 'Kochi', 'Kerala'],
            ['Farida Qureshi', 'individual', 'Hyderabad', 'Telangana'],
            ['Greenfield Logistics', 'organization', 'Pune', 'Maharashtra'],
            ['Devansh Pillai', 'individual', 'Ahmedabad', 'Gujarat'],
            ['Sreejan Tech Solutions', 'company', 'Chennai', 'Tamil Nadu'],
            ['Manjula Reddy', 'individual', 'Visakhapatnam', 'Andhra Pradesh'],
            ['Heritage Builders', 'company', 'Lucknow', 'Uttar Pradesh'],
            ['Karanjit Bose', 'individual', 'Kolkata', 'West Bengal'],
            ['Ananya Krishnan', 'individual', 'Thiruvananthapuram', 'Kerala'],
        ];

        $clients = collect();
        foreach ($clientProfiles as $index => [$name, $type, $city, $state]) {
            $clients->push(Client::create([
                'chamber_id' => $chamber->id,
                'client_number' => sprintf('CL-2026-%04d', $index + 1),
                'client_type' => $type,
                'name' => $name,
                'mobile' => '98'.str_pad((string) (10000000 + $index), 8, '0', STR_PAD_LEFT),
                'email' => Str::slug($name).'@demo-client.test',
                'city' => $city,
                'state' => $state,
                'assigned_advocate_id' => $index % 2 === 0 ? $ravi->id : $junior->id,
                'created_by' => $ravi->id,
            ]));
        }

        $courts = collect([
            Court::create(['chamber_id' => $chamber->id, 'name' => 'City Civil Court, Bengaluru', 'court_type' => 'civil', 'city' => 'Bengaluru', 'state' => 'Karnataka']),
            Court::create(['chamber_id' => $chamber->id, 'name' => 'Sessions Court, Bengaluru Urban', 'court_type' => 'criminal', 'city' => 'Bengaluru', 'state' => 'Karnataka']),
            Court::create(['chamber_id' => $chamber->id, 'name' => 'High Court of Karnataka', 'court_type' => 'high_court', 'city' => 'Bengaluru', 'state' => 'Karnataka']),
        ]);

        $matterTitles = [
            'Recovery of trade dues',
            'Bail application — IPC 420',
            'Shareholder oppression petition',
            'Divorce & custody mediation',
            'Specific performance of sale deed',
            'Arbitration under A&C Act',
            'Consumer complaint — defective vehicle',
            'Wrongful termination challenge',
            'Landlord-tenant eviction suit',
            'Trademark infringement notice',
            'NI Act Section 138 complaint',
            'Probate of registered will',
        ];

        $matters = collect();
        foreach ($matterTitles as $index => $title) {
            $client = $clients->get($index % $clients->count());
            $category = $categories->get($index % $categories->count());
            $matters->push(Matter::create([
                'chamber_id' => $chamber->id,
                'matter_number' => sprintf('MAT-2026-%04d', $index + 1),
                'title' => $title.' — '.$client->name,
                'client_id' => $client->id,
                'category_id' => $category->id,
                'assigned_advocate_id' => $ravi->id,
                'opened_date' => now()->subDays(40 - $index),
                'priority' => $index % 3 === 0 ? 'high' : 'normal',
                'status' => $index % 5 === 0 ? 'closed' : 'open',
                'stage' => ['pleadings', 'evidence', 'arguments', 'judgment'][$index % 4],
            ]));

            MatterEvent::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matters->last()->id,
                'event_type' => 'matter_created',
                'title' => 'Matter opened',
                'description' => 'Demo matter seeded for development.',
                'occurred_at' => now()->subDays(40 - $index),
                'created_by' => $ravi->id,
            ]);
        }

        $partyNames = [
            'Orchid Developers',
            'State of Karnataka',
            'BluePeak Finvest',
            'Rajesh Kulkarni',
            'MetroLine Infrastructure',
        ];

        $parties = collect();
        foreach ($partyNames as $name) {
            $parties->push(Party::create([
                'chamber_id' => $chamber->id,
                'name' => $name,
                'party_type' => 'organization',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'metadata' => ['aliases' => [Str::upper(Str::substr($name, 0, 4)).' Group']],
            ]));
        }

        foreach ($matters->take(8) as $idx => $matter) {
            MatterParty::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'party_id' => $parties->get($idx % $parties->count())->id,
                'side' => 'respondent',
            ]);
        }

        foreach ($matters->take(6) as $idx => $matter) {
            CourtCase::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'court_id' => $courts->get($idx % $courts->count())->id,
                'case_number' => 'OS-'.(1200 + $idx).'/2025',
                'cnr_number' => 'KABC0'.(100000 + $idx).'202500123',
                'title' => $matter->title,
                'case_type' => 'original_suit',
                'status' => 'active',
                'filing_date' => now()->subMonths(3),
            ]);
        }

        $novemberSlots = [
            now()->setDate(2026, 11, 3)->setTime(11, 0),
            now()->setDate(2026, 11, 5)->setTime(10, 30),
            now()->setDate(2026, 11, 7)->setTime(14, 15),
            now()->setDate(2026, 11, 10)->setTime(11, 45),
            now()->setDate(2026, 11, 12)->setTime(9, 30),
            now()->setDate(2026, 11, 15)->setTime(15, 0),
            now()->setDate(2026, 11, 18)->setTime(10, 0),
            now()->setDate(2026, 11, 21)->setTime(11, 30),
            now()->setDate(2026, 11, 24)->setTime(13, 0),
            now()->setDate(2026, 11, 28)->setTime(16, 0),
        ];

        $courtCases = CourtCase::forChamber($chamber->id)->get();

        foreach ($novemberSlots as $index => $slot) {
            $matter = $matters->get($index % $matters->count());
            $case = $courtCases->firstWhere('matter_id', $matter->id);
            Hearing::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'court_case_id' => $case?->id,
                'court_id' => $case?->court_id ?? $courts->first()->id,
                'scheduled_at' => $slot,
                'hearing_time' => $slot->format('H:i:s'),
                'hearing_type' => $index % 2 === 0 ? 'regular' : 'interim',
                'status' => 'scheduled',
                'bench' => 'Court Hall '.(($index % 4) + 1),
                'assigned_advocate_id' => $ravi->id,
                'supporting_advocate_id' => $index % 3 === 0 ? $junior->id : null,
                'preparation_status' => $index % 2 === 0 ? 'in_progress' : 'not_started',
                'listing_status' => 'listed',
                'court_date_verified' => true,
            ]);
        }

        foreach ($matters->take(10) as $index => $matter) {
            $amount = 35000 + ($index * 7500);
            FeeEntry::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'description' => 'Professional fees — demo tranche '.($index + 1),
                'amount' => $amount,
                'entry_date' => now()->setDate(2026, 11, min(20, $index + 1)),
                'recorded_by' => $ravi->id,
            ]);
        }

        Storage::disk('private')->makeDirectory("chambers/{$chamber->id}/documents");

        for ($i = 1; $i <= 3; $i++) {
            $matter = $matters->get($i - 1);
            $path = "chambers/{$chamber->id}/documents/demo-{$i}.pdf";
            Storage::disk('private')->put($path, '%PDF-1.4 demo document '.$i);

            $document = Document::create([
                'chamber_id' => $chamber->id,
                'matter_id' => $matter->id,
                'title' => 'Pleading bundle '.$i,
                'category' => ['petitions', 'applications', 'evidence'][$i - 1],
                'document_type' => 'pleading',
                'file_path' => $path,
                'original_filename' => "demo-{$i}.pdf",
                'mime_type' => 'application/pdf',
                'file_size' => Storage::disk('private')->size($path),
                'scan_status' => 'clean',
                'uploaded_by' => $ravi->id,
            ]);

            DocumentVersion::create([
                'chamber_id' => $chamber->id,
                'document_id' => $document->id,
                'version_number' => 1,
                'file_path' => $path,
                'mime_type' => 'application/pdf',
                'file_size' => $document->file_size,
                'original_filename' => $document->original_filename,
                'scan_status' => 'clean',
                'created_by' => $ravi->id,
            ]);
        }

        DocumentTemplate::create([
            'chamber_id' => $chamber->id,
            'name' => 'Legal Notice',
            'template_type' => 'notice',
            'body' => "LEGAL NOTICE\n\nTo,\n{{opposing_party}}\n\nUnder instructions of our client {{client_name}} in Matter {{matter_number}} / Case {{case_number}} before {{court_name}}.\n\nDate: {{document_date}}\n\nAdvocate: {{advocate_name}}",
            'variables' => ['client_name', 'matter_number', 'case_number', 'court_name', 'opposing_party', 'advocate_name', 'document_date'],
            'is_active' => true,
        ]);

        Task::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matters->first()->id,
            'title' => 'File reply to interim application',
            'assigned_to' => $junior->id,
            'created_by' => $ravi->id,
            'status' => 'pending',
            'due_date' => now()->addDays(3),
        ]);

        Task::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matters->get(1)->id,
            'title' => 'Overdue — compile chronology of events',
            'assigned_to' => $ravi->id,
            'created_by' => $ravi->id,
            'status' => 'pending',
            'due_date' => now()->subDays(2),
            'priority' => 'high',
        ]);

        Task::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matters->get(2)->id,
            'title' => 'Due today — verify vakalatnama on record',
            'assigned_to' => $ravi->id,
            'created_by' => $ravi->id,
            'status' => 'in_progress',
            'due_date' => now()->toDateString(),
            'priority' => 'normal',
        ]);

        $causeList = CauseList::create([
            'chamber_id' => $chamber->id,
            'court_id' => $courts->first()->id,
            'advocate_id' => $ravi->id,
            'list_date' => now()->setDate(2026, 11, 21),
            'source' => 'Demo manual board',
            'source_type' => 'manual',
            'verified' => true,
            'verified_at' => now(),
        ]);

        $sampleCase = $courtCases->first();
        CauseListEntry::create([
            'chamber_id' => $chamber->id,
            'cause_list_id' => $causeList->id,
            'court_case_id' => $sampleCase?->id,
            'case_number' => $sampleCase?->case_number,
            'cnr_number' => $sampleCase?->cnr_number,
            'advocate_id' => $ravi->id,
            'serial_number' => 1,
            'item_number' => '101',
            'remarks' => 'For arguments',
            'match_status' => $sampleCase ? 'matched' : 'unmatched',
            'matched_at' => $sampleCase ? now() : null,
        ]);

        LegalDeadline::create([
            'chamber_id' => $chamber->id,
            'matter_id' => $matters->first()->id,
            'title' => 'Limitation reply — manually tracked',
            'description' => 'Registered from client instructions; no automatic limitation computation.',
            'due_date' => now()->setDate(2026, 11, 28),
            'deadline_type' => 'filing',
            'basis' => 'Client memo dated 10 Nov 2026',
            'source' => 'manual_register',
            'verification_status' => 'unverified',
            'status' => 'pending',
            'assigned_to' => $ravi->id,
            'created_by' => $ravi->id,
        ]);

        foreach ([
            ['Upcoming hearing tomorrow', 'Regular hearing listed in City Civil Court.'],
            ['Task overdue', 'Compile chronology is past due.'],
            ['Cause list verified', 'Daily board for today is marked verified.'],
        ] as $i => [$title, $message]) {
            AppNotification::create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\DemoReminder',
                'notifiable_type' => User::class,
                'notifiable_id' => $ravi->id,
                'chamber_id' => $chamber->id,
                'data' => [
                    'type' => 'demo',
                    'title' => $title,
                    'message' => $message,
                ],
                'read_at' => $i === 2 ? now() : null,
            ]);
        }

        ActivityLog::create([
            'chamber_id' => $chamber->id,
            'log_name' => 'demo',
            'description' => 'Demo chamber seeded with fictional matters and hearings.',
            'properties' => ['seed' => 'DemoSeeder'],
        ]);

        $portalMatter = $matters->first();
        $portalClient = $portalMatter->client;

        $clientUser = User::create([
            'name' => $portalClient->name,
            'email' => 'client@advocatesuite.test',
            'password' => 'Password@123',
            'current_chamber_id' => $chamber->id,
            'status' => 'active',
        ]);
        $clientUser->assignRole('client');

        ChamberMember::create([
            'chamber_id' => $chamber->id,
            'user_id' => $clientUser->id,
            'designation' => 'Client Portal',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $portalClient->update(['portal_user_id' => $clientUser->id]);

        PortalMatterAccess::create([
            'chamber_id' => $chamber->id,
            'user_id' => $clientUser->id,
            'matter_id' => $portalMatter->id,
            'granted_by' => $ravi->id,
        ]);

        $sharedDocument = Document::query()->where('matter_id', $portalMatter->id)->first();
        if ($sharedDocument) {
            DocumentShare::create([
                'chamber_id' => $chamber->id,
                'document_id' => $sharedDocument->id,
                'shared_with_user_id' => $clientUser->id,
                'shared_by' => $ravi->id,
            ]);
        }

        $update = ClientUpdate::create([
            'chamber_id' => $chamber->id,
            'client_id' => $portalClient->id,
            'matter_id' => $portalMatter->id,
            'title' => 'Hearing listed next week',
            'summary' => 'Your matter is listed for arguments. We will share the exact board number after cause list verification.',
            'visible_to_client' => true,
            'created_by' => $ravi->id,
            'approved_at' => now(),
            'approved_by' => $ravi->id,
        ]);

        ClientMessage::create([
            'chamber_id' => $chamber->id,
            'client_id' => $portalClient->id,
            'matter_id' => $portalMatter->id,
            'sender_id' => $ravi->id,
            'subject' => 'Documents required',
            'body' => 'Please upload the latest bank statement through the client portal.',
            'channel' => 'internal',
        ]);

        Hearing::query()
            ->where('matter_id', $portalMatter->id)
            ->limit(1)
            ->update(['client_portal_approved' => true]);
    }
}