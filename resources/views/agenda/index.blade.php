@extends('layouts.base', ['title' => 'Agenda | T.Link'])

@section('content')
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-6 py-6">
        @include('agenda.partials.calendar')
        @include('agenda.partials.tasks')
    </main>
</div>
@vite(['resources/js/office-calendar.js'])
@endsection
