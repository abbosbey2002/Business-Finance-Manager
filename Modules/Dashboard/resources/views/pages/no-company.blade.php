@extends('dashboard::layouts.app')

@section('title', 'Welcome')

@section('content')
    <x-dashboard::empty-state
        title="No company yet"
        description="Your account is not linked to a company. Ask your owner for an invitation, or contact support."
        icon="◌" />
@endsection
