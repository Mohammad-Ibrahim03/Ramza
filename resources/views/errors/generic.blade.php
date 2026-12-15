@extends('errors.ramza')
@section('code', (string) $status)
@section('heading', $heading)
@section('explanation', $status === 419 ? 'Refresh the page before sending your form again.' : 'We couldn’t complete your request. Please try again later.')
