@extends('pdf.layout')

@section('content')
    <div class="section">Period: {{ $fmt::date($from) }} — {{ $fmt::date($to) }}</div>
    <table class="data">
        <thead>
            <tr>
                <th>Task</th>
                <th>Matter</th>
                <th>Assignee</th>
                <th>Due</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tasks as $task)
                <tr>
                    <td>{{ $task->title }}</td>
                    <td>{{ $task->matter?->matter_number ?? '—' }}</td>
                    <td>{{ $task->assignee?->name ?? '—' }}</td>
                    <td>{{ $fmt::date($task->due_date) }}</td>
                    <td>{{ $task->status }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No tasks in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection