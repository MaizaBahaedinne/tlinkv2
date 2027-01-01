@extends('layouts.base', ['title' => $member->name.' | T.Link'])

@section('content')
<div class="profile-shell min-h-screen pb-12 text-slate-800">
    @include('partials.app-header')
    @include('profile.partials.layout', ['person' => $member, 'editable' => false])
</div>
@endsection
