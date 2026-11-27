<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CauseListResource;
use App\Models\CauseList;
use App\Services\CauseListImportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CauseListController extends Controller
{
    public function __construct(private readonly CauseListImportService $imports) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = CauseList::query()
            ->with(['court:id,name'])
            ->withCount('entries')
            ->when($request->filled('list_date'), fn ($q) => $q->whereDate('list_date', $request->string('list_date')))
            ->when($request->filled('court_id'), fn ($q) => $q->where('court_id', $request->integer('court_id')))
            ->when($request->filled('advocate_id'), fn ($q) => $q->where('advocate_id', $request->integer('advocate_id')))
            ->orderByDesc('list_date');

        return CauseListResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'court_id' => ['nullable', 'exists:courts,id'],
            'advocate_id' => ['nullable', 'exists:users,id'],
            'list_date' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
            'source_type' => ['nullable', Rule::in(['manual', 'file_import', 'authorized_api'])],
            'verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['source_type'] = $data['source_type'] ?? 'manual';
        $data['verified'] = (bool) ($data['verified'] ?? false);
        if ($data['verified']) {
            $data['verified_at'] = now();
        }

        $causeList = CauseList::create($data);

        return response()->json(['data' => CauseListResource::make($causeList->load('court'))], 201);
    }

    public function show(CauseList $causeList): JsonResponse
    {
        $causeList->load(['court', 'entries.courtCase']);

        return response()->json(['data' => CauseListResource::make($causeList)]);
    }

    public function update(Request $request, CauseList $causeList): JsonResponse
    {
        $data = $request->validate([
            'court_id' => ['nullable', 'exists:courts,id'],
            'advocate_id' => ['nullable', 'exists:users,id'],
            'list_date' => ['sometimes', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
            'source_type' => ['nullable', Rule::in(['manual', 'file_import', 'authorized_api'])],
            'verified' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        if (array_key_exists('verified', $data) && $data['verified'] && ! $causeList->verified) {
            $data['verified_at'] = now();
        }

        $causeList->update($data);

        return response()->json(['data' => CauseListResource::make($causeList->fresh('court'))]);
    }

    public function destroy(CauseList $causeList): JsonResponse
    {
        $causeList->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }

    public function import(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'court_id' => ['nullable', 'integer', 'exists:courts,id'],
            'list_date' => ['nullable', 'date'],
            'column_map' => ['nullable', 'array'],
            'column_map.serial_number' => ['nullable', 'string'],
            'column_map.item_number' => ['nullable', 'string'],
            'column_map.case_number' => ['nullable', 'string'],
            'column_map.cnr_number' => ['nullable', 'string'],
            'column_map.remarks' => ['nullable', 'string'],
        ]);

        $parsed = $this->imports->parseUploadedFile(
            $request->file('file'),
            $data['column_map'] ?? null
        );
        $analysis = $this->imports->buildPreview($parsed['rows']);

        return response()->json([
            'data' => [
                'mapped_preview' => collect($analysis['preview'])->take(50)->map(fn ($row) => $row['mapped'])->values(),
                'preview' => $analysis['preview'],
                'headers' => $parsed['headers'],
                'suggested_map' => $parsed['suggested_map'],
                'import_key' => $parsed['fingerprint'],
                'source_name' => $request->file('file')->getClientOriginalName(),
                'court_id' => $data['court_id'] ?? null,
                'list_date' => $data['list_date'] ?? now()->toDateString(),
            ],
            'meta' => [
                'stub' => false,
                'committed' => false,
                'message' => 'Preview only — confirm import to persist entries. No scraping.',
                'total_rows' => count($parsed['rows']),
                'duplicates' => $analysis['duplicates'],
                'matched' => $analysis['matched'],
                'unmatched' => $analysis['unmatched'],
            ],
        ]);
    }

    public function importPreview(Request $request): JsonResponse
    {
        if ($request->hasFile('file')) {
            return $this->import($request);
        }

        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['array'],
            'column_map' => ['nullable', 'array'],
            'column_map.serial_number' => ['nullable', 'string'],
            'column_map.item_number' => ['nullable', 'string'],
            'column_map.case_number' => ['nullable', 'string'],
            'column_map.cnr_number' => ['nullable', 'string'],
            'column_map.remarks' => ['nullable', 'string'],
        ]);

        $map = $data['column_map'] ?? [
            'serial_number' => 'serial_number',
            'item_number' => 'item_number',
            'case_number' => 'case_number',
            'cnr_number' => 'cnr_number',
            'remarks' => 'remarks',
        ];

        $mappedRows = collect($data['rows'])->map(function ($row) use ($map) {
            $mapped = [];
            foreach ($map as $field => $column) {
                $mapped[$field] = is_array($row) ? (string) ($row[$column] ?? $row[$field] ?? '') : '';
            }

            return ['mapped' => $mapped];
        })->all();

        $analysis = $this->imports->buildPreview($mappedRows);

        return response()->json([
            'data' => $analysis['preview'],
            'meta' => [
                'stub' => false,
                'committed' => false,
                'message' => 'Import preview only — confirm to commit. No external scraping.',
                'total_rows' => count($mappedRows),
                'duplicates' => $analysis['duplicates'],
                'matched' => $analysis['matched'],
                'unmatched' => $analysis['unmatched'],
            ],
        ]);
    }

    public function importCommit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'import_key' => ['required', 'string', 'max:64'],
            'source_name' => ['required', 'string', 'max:255'],
            'list_date' => ['required', 'date'],
            'court_id' => ['nullable', 'integer', 'exists:courts,id'],
            'advocate_id' => ['nullable', 'integer', 'exists:users,id'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.case_number' => ['nullable', 'string', 'max:100'],
            'entries.*.cnr_number' => ['nullable', 'string', 'max:100'],
            'entries.*.serial_number' => ['nullable'],
            'entries.*.item_number' => ['nullable', 'string', 'max:50'],
            'entries.*.remarks' => ['nullable', 'string'],
            'manual_matches' => ['nullable', 'array'],
            'manual_matches.*' => ['nullable', 'integer', 'exists:court_cases,id'],
        ]);

        $list = $this->imports->commit(
            (int) app('current_chamber_id'),
            $data['court_id'] ?? null,
            $data['list_date'],
            $data['source_name'],
            $data['import_key'],
            $data['entries'],
            $data['manual_matches'] ?? [],
            $data['advocate_id'] ?? $request->user()?->id,
        );

        return response()->json([
            'data' => CauseListResource::make($list),
            'meta' => [
                'committed' => true,
                'idempotent' => $list->wasRecentlyCreated === false,
                'entries_count' => $list->entries->count(),
            ],
        ], $list->wasRecentlyCreated ? 201 : 200);
    }

    public function dailyBoard(Request $request): JsonResponse
    {
        $data = $request->validate([
            'list_date' => ['required', 'date'],
            'group_by' => ['nullable', Rule::in(['advocate', 'court'])],
        ]);

        $groupBy = $data['group_by'] ?? 'advocate';
        $date = Carbon::parse($data['list_date'])->toDateString();

        $lists = CauseList::query()
            ->with(['entries.courtCase', 'court', 'advocate:id,name'])
            ->whereDate('list_date', $date)
            ->get();

        $grouped = [];

        foreach ($lists as $list) {
            foreach ($list->entries as $entry) {
                $key = $groupBy === 'court'
                    ? (string) ($list->court?->name ?? 'Court '.$list->court_id)
                    : (string) ($entry->advocate_id ?? $list->advocate_id ?? 'unassigned');

                $grouped[$key][] = [
                    'cause_list_id' => $list->id,
                    'entry_id' => $entry->id,
                    'serial_number' => $entry->serial_number,
                    'item_number' => $entry->item_number,
                    'case_number' => $entry->case_number,
                    'cnr_number' => $entry->cnr_number,
                    'remarks' => $entry->remarks,
                    'court' => $list->court?->only(['id', 'name']),
                    'court_case' => $entry->courtCase?->only(['id', 'case_number', 'cnr_number', 'title']),
                ];
            }
        }

        return response()->json([
            'data' => collect($grouped)->map(fn ($items, $label) => [
                'group' => $label,
                'entries' => array_values($items),
            ])->values(),
            'meta' => ['list_date' => $date, 'group_by' => $groupBy],
        ]);
    }
}