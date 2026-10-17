@extends('errors.layout')

@php
    // A message passed to abort(403, '...') is written for the person; the framework's default is not.
    $reason = $exception->getMessage();
    $reason = in_array($reason, ['', 'Forbidden', 'This action is unauthorized.'], true) ? null : $reason;
@endphp

@section('title', "You can't open this page")
@section('code', '403')
@section('heading', "You can't open this page")
@section('message', $reason ?? 'This page belongs to a different kind of account, or to another organization. If you think you should have access, sign in with the right account.')
