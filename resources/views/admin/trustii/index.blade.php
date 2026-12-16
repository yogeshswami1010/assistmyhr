@extends('layouts.app')

@section('content')
    <section class="rounded-xl border border-gray-200 bg-white p-5" aria-labelledby="trustii-heading">
        <h1 id="trustii-heading" class="text-lg font-semibold">Trustii Background Checks</h1>
        @if($unavailableReason)
            <div role="status" class="mt-4 rounded-lg bg-gray-50 p-4">
                <strong>Trustii is enabled for this workspace.</strong>
                <p class="mt-1">{{ $unavailableReason }}</p>
            </div>
        @else
            <p class="mt-2 text-sm text-gray-600">
                Open a candidate profile and select <strong>Trustii background check</strong> to send an invitation.
                For an existing check, open the candidate and select <strong>Refresh Trustii</strong>.
            </p>
            <a class="mt-4 inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white"
               href="{{ tenant_route('admin.job-applications.table') }}">Open job applications</a>

            <h2 class="mt-6 font-semibold">Recent checks</h2>
            @if($checks->isEmpty())
                <p class="mt-2 text-sm text-gray-600">No checks have been requested for active candidates.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b text-gray-600">
                                <th class="py-3 pr-4">Candidate</th>
                                <th class="py-3 pr-4">Last known status</th>
                                <th class="py-3">Last updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checks as $check)
                                <tr class="border-b">
                                    <td class="py-3 pr-4">
                                        <a class="font-medium text-blue-600 underline" href="{{ tenant_route('admin.job-applications.table', ['open' => $check->id, 'tab' => 'details']) }}">
                                            {{ $check->full_name }}
                                        </a>
                                    </td>
                                    <td class="py-3 pr-4">{{ $check->check_status }}</td>
                                    <td class="py-3">{{ $check->checked_at }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $checks->links() }}
            @endif
        @endif
    </section>
@endsection
