<!-- ========== Left Sidebar Start ========== -->
<style>
    body[data-sidebar-size=sm] .vertical-menu {
        position: fixed !important;
    }
</style>

<div class="vertical-menu">

    <!-- LOGO -->
    <div class="navbar-brand-box">
        <a href="{{url('index')}}" class="logo logo-dark">
            <span class="logo-sm">
                <img src="{{ URL::asset('/assets/images/logo-sm.png') }}" alt="" height="22">
            </span>
            <span class="logo-lg">
                <img src="{{ URL::asset('/assets/images/logo-dark.png') }}" alt="" height="20">
            </span>
        </a>

        <a href="{{url('index')}}" class="logo logo-light">
            <span class="logo-sm">
                <img src="{{ URL::asset('/assets/images/logo-sm.png') }}" alt="" height="22">
            </span>
            <span class="logo-lg">
                <img src="{{ URL::asset('/assets/images/logo-light.png') }}" alt="" height="20">
            </span>
        </a>
    </div>

    <button type="button" class="btn btn-sm px-3 font-size-16 header-item waves-effect vertical-menu-btn">
        <i class="fa fa-fw fa-bars"></i>
    </button>



    <!-- 
    <div data-simplebar class="sidebar-menu-scroll">

        <div id="sidebar-menu">
            <ul class="metismenu list-unstyled" id="side-menu">
                <li class="menu-title">@lang('translation.Menu')</li>

                <li>
                    <a href="{{url('index')}}">
                        <i class="uil-home-alt"></i><span class="badge rounded-pill bg-primary float-end">01</span>
                        <span>@lang('translation.Dashboard')</span>
                    </a>
                </li>

                <li>
                    <a href="javascript: void(0);" class="has-arrow waves-effect">
                        <i class="uil uil-database"></i>
                        <span>Master's</span>
                    </a>
                    <ul class="sub-menu" aria-expanded="true">
                        <li>
                            <a href="{{ route('roles.index') }}" class="waves-effect">
                                <i class="uil uil-user-check"></i>
                                <span>Role Master</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('universities.index') }}" class="waves-effect">
                                <i class="uil uil-university"></i> 
                                <span>University Master</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="menu-title">@lang('translation.Apps')</li>


                <li>
                    <a href="javascript: void(0);" class="has-arrow waves-effect">
                        <i class="uil uil-database"></i>
                        <span>Super Admin</span>
                    </a>
                    <ul class="sub-menu" aria-expanded="true">
                        <li>
                            <a href="{{ route('auth.settings') }}" class="waves-effect">
                                <i class="uil uil-setting"></i> 
                                <span>Auth Setting</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('forms.index') }}" class="waves-effect">
                                <i class="uil uil-setting"></i> 
                                <span>Screen Master</span>
                            </a>
                        </li>
                    </ul>
                </li>

            </ul>
        </div>
    </div> -->


    <div data-simplebar class="sidebar-menu-scroll">
        <div id="sidebar-menu">
            <ul class="metismenu list-unstyled" id="side-menu">

                @foreach($sideMenus as $menu)

                {{-- NOSUB (clickable) --}}
                @if($menu['menu_type'] === 'nosub')
                <li>
                    <a href="{{ action([
                            'App\Http\Controllers\\' . $menu['controller'],
                            $menu['action']
                        ]) }}">
                        <i class="{{ $menu['form_icon'] }}"></i>
                        <span>{{ $menu['form_name'] }}</span>
                    </a>
                </li>

                {{-- PARENT (NOT clickable) --}}
                @elseif($menu['menu_type'] === 'parent')
                <li>
                    <a href="javascript:void(0);" class="has-arrow">
                        <i class="{{ $menu['form_icon'] }}"></i>
                        <span>{{ $menu['form_name'] }}</span>
                    </a>

                    @if(!empty($menu['children']))
                    <ul class="sub-menu">
                        @foreach($menu['children'] as $child)
                        <li>
                            <a href="{{ action([
                                            'App\Http\Controllers\\' . $child->controller_name,
                                            $child->action_name
                                        ]) }}">
                <i class="{{ $child->form_icon }}"></i>
                                {{ $child->form_name }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </li>
                @endif

                @endforeach

            </ul>
        </div>
    </div>




</div>
<!-- Left Sidebar End -->