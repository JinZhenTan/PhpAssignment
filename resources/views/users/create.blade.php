{{--
    Module 1: User and Role Management
    Author: Ng Shao Kang (Member A)
    Student Affairs adds a staff account.
--}}
@extends('layouts.app')
@section('title', 'Add staff account')
@section('content')
    <x-page-head title="Add staff account" sub="Students register themselves. Staff and admin accounts are created here." :crumbs="['Users and roles' => route('users.index'), 'Add staff account' => '#']" />
    <form method="post" action="{{ route('users.store') }}" class="row" novalidate>
        @csrf
        <x-panel title="New account" :pad="true" :maxw="760">
            <div class="grid2">
                <label class="fld"><span>Account type</span><select class="inp" name="type"><option value="staff">Staff</option><option value="admin" @selected(old('type') === 'admin')>Admin (Student Affairs)</option></select></label>
                <label class="fld"><span>Full name</span><input class="inp" name="name" value="{{ old('name') }}" required></label>
                <label class="fld"><span>Staff email</span><input class="inp" type="email" name="email" value="{{ old('email') }}" placeholder="name@tarc.edu.my" required></label>
                <label class="fld"><span>Staff ID</span><input class="inp" name="staff_no" value="{{ old('staff_no') }}" placeholder="S1234" required></label>
                <label class="fld"><span>Department</span><input class="inp" name="department" value="{{ old('department') }}" list="departments" required>
                    <datalist id="departments"><option value="Division of Facilities Management"><option value="Division of Student Affairs"><option value="Faculty of Computing and Information Technology"><option value="Faculty of Accountancy, Finance and Business"></datalist>
                    <small>Facility staff must be in the Division of Facilities Management.</small></label>
                <label class="fld"><span>Position</span><input class="inp" name="position" value="{{ old('position') }}" placeholder="Lecturer"></label>
            </div>
            <div style="display: flex; gap: 8px; justify-content: flex-end"><a class="btn" href="{{ route('users.index') }}">Cancel</a><button class="btn btn-primary" type="submit">Create account</button></div>
        </x-panel>
    </form>
@endsection
