{{-- Pages that still have their old design, shown inside the new frame. --}}
@php
    /** @var OGame\Services\PlayerService $currentPlayer */
    /** @var OGame\Services\PlanetService $currentPlanet */
    /** @var OGame\Services\SettingsService $settings */
@endphp
@extends('ingame.layouts.frame')

@section('body_class', 'ogame lang-en default no-touch')

@section('head')
    <meta name="game-universe-speed" content="{{ $settings->economySpeed() }}">
    <meta name="game-universe-speed-fleet" content="{{ $settings->fleetSpeed() }}">
    <meta name="game-player-id" content="{{ $currentPlayer->getId() }}">
    <meta name="game-player-name" content="{{ $currentPlayer->getUsername(false) }}">
    <meta name="game-planet-id" content="{{ $currentPlanet->getPlanetId() }}">
    <meta name="game-planet-name" content="{{ $currentPlanet->getPlanetName() }}">
    <meta name="game-planet-coordinates" content="{{ $currentPlanet->getPlanetCoordinates()->asString() }}">
    @vite(['resources/css/old-pages.css', 'resources/js/ingame.js'])

    <script type="text/javascript">
        // Define timerHandler globally to prevent simpleCountdown errors
        if (!window.timerHandler) {
            window.timerHandler = {
                timers: [],
                callbacks: [],
                register: function(timer) {
                    this.timers.push(timer);
                },
                unregister: function(timer) {
                    var index = this.timers.indexOf(timer);
                    if (index > -1) {
                        this.timers.splice(index, 1);
                    }
                },
                appendCallback: function(callback) {
                    this.callbacks.push(callback);
                },
                init: function() {
                    // Initialize timer handler
                },
                stop: function() {
                    // Stop all timers
                }
            };
        }

        // Define LocalizationStrings for time formatting
        if (!window.LocalizationStrings) {
            window.LocalizationStrings = {
                timeunits: {
                    short: {
                        day: 'd',
                        hour: 'h',
                        minute: 'm',
                        second: 's'
                    },
                    long: {
                        day: 'day',
                        hour: 'hour',
                        minute: 'minute',
                        second: 'second'
                    }
                }
            };
        }

        window.token = "{{ csrf_token() }}";
        var inventoryObj;
        $.holdReady(true);

        var s = setInterval(function () {
            if (typeof initEmpireEquipment === "function") {
                $.holdReady(false);
                clearInterval(s);
            }
        }, 1);
    </script>

@endsection

@section('screen')
    <div id="sc-legacy">
        <div id="pageContent">
            <div id="middle">
                <div id="eventboxContent" style="display: none;"></div>
                <script type="text/javascript">
                    var session = "3c442273a6de4c8f79549e78f4c3ca50e7ea7580";
                    var vacation = 0;
                    var timerHandler = new TimerHandler();

                    function redirectPremium() {
                        location.href = "{{ route('premium.index', ['showDarkMatter' => 1]) }}#TODO_premium&showDarkMatter=1";
                    }

                    var playerId = "{{ $currentPlayer->getId() }}";
                    var playerName = "{{ $currentPlayer->getUsername(false) }}";
                    var player = {
                        "playerId": {{ $currentPlayer->getId() }},
                        "name": "{{ $currentPlayer->getUsername(false) }}",
                        "hasCommander": false,
                        "hasAPassword": true
                    };
                    var hasAPassword = true;
                    var jsloca = {!! json_encode([
                        'INTERNAL_ERROR'               => __('t_ingame.layout.js_internal_error'),
                        'LOCA_ALL_YES'                 => __('t_ingame.shared.yes'),
                        'LOCA_ALL_NO'                  => __('t_ingame.shared.no'),
                        'LOCA_NOTIFY_ERROR'            => __('t_ingame.shared.error'),
                        'LOCA_NOTIFY_INFO'             => __('t_ingame.layout.js_notify_info'),
                        'LOCA_NOTIFY_SUCCESS'          => __('t_ingame.layout.js_notify_success'),
                        'LOCA_NOTIFY_WARNING'          => __('t_ingame.layout.js_notify_warning'),
                        'COMBATSIM_PLANNING'           => __('t_ingame.layout.js_combatsim_planning'),
                        'COMBATSIM_PENDING'            => __('t_ingame.layout.js_combatsim_pending'),
                        'COMBATSIM_DONE'               => __('t_ingame.layout.js_combatsim_done'),
                        'MSG_RESTORE'                  => __('t_ingame.layout.js_msg_restore'),
                        'MSG_DELETE'                   => __('t_ingame.layout.js_msg_delete'),
                        'COPIED_TO_CLIPBOARD'          => __('t_ingame.layout.js_copied'),
                        'LOCA_ALL_NETWORK_ATTENTION'   => __('t_ingame.shared.caution'),
                        'LOCA_NETWORK_MSG_GAMEOPERATOR'=> __('t_ingame.layout.js_report_operator'),
                    ]) !!};
                    var session = "3c442273a6de4c8f79549e78f4c3ca50e7ea7580";
                    var isMobile = false;
                    var isMobileApp = false;
                    var isMobileOnly = false;
                    var isFacebookUser = false;
                    var overlayWidth = 770;
                    var overlayHeight = 600;
                    var isRTLEnabled = 0;
                    var activateToken = "e018389e3827e1499e41d35e3c811283";
                    var miniFleetToken = "4002a42efaeb2808f6c232594fb09aa4";
                    var currentPage = "overview";
                    // BBCode preview is handled client-side with custom parser (buddyBBCodeParser)
                    // Empty string prevents CORS errors while custom handlers override the preview
                    var bbcodePreviewUrl = "";
                    var popupWindows = [];
                    var fleetDeutSaveFactor = 1;
                    var honorScore = 0;
                    var darkMatter = 0;
                    var serverTime = new Date('{{ Carbon\Carbon::now() }}');
                    var localTime = new Date();
                    var timeDiff = serverTime - localTime;
                    localTS = localTime.getTime();
                    var startServerTime = localTime.getTime() - (0) - localTime.getTimezoneOffset() * 60 * 1000;
                    var LocalizationStrings = {!! json_encode([
                        'timeunits'            => ['short' => ['year' => 'y', 'month' => 'm', 'week' => 'w', 'day' => 'd', 'hour' => 'h', 'minute' => 'm', 'second' => 's']],
                        'status'               => ['ready' => __('t_ingame.layout.js_time_done')],
                        'decimalPoint'         => '.',
                        'thousandSeperator'    => ',',
                        'unitMega'             => 'M',
                        'unitKilo'             => 'K',
                        'unitMilliard'         => 'B',
                        'question'             => __('t_ingame.layout.js_question'),
                        'error'                => __('t_ingame.shared.error'),
                        'loading'              => __('t_ingame.layout.loading'),
                        'yes'                  => __('t_ingame.shared.yes'),
                        'no'                   => __('t_ingame.shared.no'),
                        'ok'                   => __('t_ingame.layout.js_ok'),
                        'attention'            => __('t_ingame.shared.caution'),
                        'outlawWarning'        => __('t_ingame.layout.js_outlaw_warning'),
                        'lastSlotWarningMoon'  => __('t_ingame.layout.js_last_slot_moon'),
                        'lastSlotWarningPlanet'=> __('t_ingame.layout.js_last_slot_planet'),
                        'forcedVacationWarning'=> __('t_ingame.layout.js_forced_vacation'),
                        'moreDetails'          => __('t_ingame.layout.js_more_details'),
                        'lessDetails'          => __('t_ingame.layout.js_less_details'),
                        'planetOrder'          => ['lock' => __('t_ingame.layout.js_planet_lock'), 'unlock' => __('t_ingame.layout.js_planet_unlock')],
                        'darkMatter'           => __('t_ingame.layout.res_dark_matter'),
                        'activateItem'         => ['upgradeItemQuestion' => __('t_ingame.layout.js_activate_item_question'), 'upgradeItemQuestionHeader' => __('t_ingame.layout.js_activate_item_header')],
                    ]) !!};
                    var constants = {
                        "espionage": 6,
                        "missleattack": 10,
                        "language": "en",
                        "name": "144"
                    };
                    var userData = {
                        "id": "108130"
                    };
                    var missleAttackLink = "{{ route('galaxy.missile-attack.overlay') }}?width=669&height=250";
                    var changeNickLink = "{{ route('changenick.overlay') }}";
                    var showOutlawWarning = true;
                    var miniFleetLink = "{{ route('fleet.dispatch.sendminifleet') }}";
                    var ogameUrl = "{{ str_replace('/', '\/', URL::to('/')) }}";
                    var startpageUrl = "{{ str_replace('/', '\/', URL::to('/')) }}";
                    // Laravel Reverb / Echo configuration for real-time chat
                    var reverbAppKey = "{{ env('REVERB_APP_KEY', '') }}";
                    var reverbHost = "{{ env('REVERB_HOST', 'localhost') }}";
                    var reverbPort = "{{ env('REVERB_PORT', '8080') }}";
                    var reverbScheme = "{{ env('REVERB_SCHEME', 'http') }}";
                    var chatUrl = "{{ route('chat.send') }}";
                    var chatHistoryUrl = "{{ route('chat.history') }}";
                    var chatUrlLoadMoreMessages = "{{ route('chat.more') }}";
                    var chatLoca = {!! json_encode([
                        'TEXT_EMPTY'               => __('t_ingame.layout.chat_text_empty'),
                        'TEXT_TOO_LONG'            => __('t_ingame.layout.chat_text_too_long'),
                        'SAME_USER'                => __('t_ingame.layout.chat_same_user'),
                        'IGNORED_USER'             => __('t_ingame.layout.chat_ignored_user'),
                        'NO_DATABASE_CONNECTION'   => __('t_ingame.layout.js_internal_error'),
                        'INVALID_PARAMETERS'       => __('t_ingame.layout.js_internal_error'),
                        'SEND_FAILED'              => __('t_ingame.layout.js_internal_error'),
                        'LOCA_ALL_ERROR_NOTACTIVATED' => __('t_ingame.layout.chat_not_activated'),
                        'X_NEW_CHATS'              => __('t_ingame.layout.chat_new_chats'),
                        'MORE_USERS'               => __('t_ingame.layout.chat_more_users'),
                    ]) !!};
                    var eventboxLoca = {!! json_encode([
                        'mission'      => __('t_ingame.layout.eventbox_mission'),
                        'missions'     => __('t_ingame.layout.eventbox_missions'),
                        'next misson'  => 'DUMMY_KEY_Nächster_fertig',
                        'type'         => 'DUMMY_KEY_Art',
                        'friendly'     => __('t_ingame.layout.eventbox_own'),
                        'neutral'      => __('t_ingame.layout.eventbox_friendly'),
                        'hostile'      => __('t_ingame.layout.eventbox_hostile'),
                        'nextEvent'    => __('t_ingame.layout.eventbox_next'),
                        'nextEventText'=> __('t_ingame.layout.eventbox_type'),
                    ]) !!};

                    var ajaxEventboxURI = "{{ route('fleet.eventbox.fetch') }}";
                    var ajaxRecallFleetURI = "{{ route('fleet.dispatch.recallfleet') }}";
                    var currentSpaceObjectId = 33624092;
                    var ajaxReloadComponentURI = "#TODO_index.php?page=standalone&ajax=1";

                    function redirectLogout() {
                        location.href = "{{ route('overview.index') }}";
                    }

                    function redirectOverview() {
                        location.href = "{{ route('overview.index') }}";
                    }

                    function redirectPlatformLogout() {
                        location.href = "{{ route('overview.index') }}";
                    }

                    // The resources are part of the frame, which only has to know that they changed.
                    function updateAjaxResourcebox() {
                        window.dispatchEvent(new Event('stratcom:refresh'));
                    }

                    function getAjaxResourcebox(callback) {
                        updateAjaxResourcebox();
                        if (typeof callback === 'function') {
                            callback();
                        }
                    }

                    var changeSettingsLink = "#TODO_page=changeSettings";
                    var changeSettingsToken = "ea77594feda8933a60595311a0f56512";
                    var eventlistLink = "{{ route('fleet.eventlist.fetch') }}";

                    function openAnnouncement() {
                        openOverlay("{{ route('overview.index') }}#TODO_page=announcement&ajax=1", {
                            'class': 'announcement',
                            zIndex: 4000
                        });
                    }

                    var planetMoveLoca = {!! json_encode([
                        'askTitle' => __('t_ingame.layout.planet_move_ask_title'),
                        'askCancel'=> __('t_ingame.layout.planet_move_ask_cancel'),
                        'yes'      => __('t_ingame.shared.yes'),
                        'no'       => __('t_ingame.shared.no'),
                        'success'  => __('t_ingame.layout.planet_move_success'),
                        'error'    => __('t_ingame.shared.error'),
                    ]) !!};

                    function openPlanetRenameGiveupBox() {
                        openOverlay("{{ route('planetabandon.overlay') }}", {
                            title: "{{ __('t_ingame.overview.abandon_rename_modal', ['planet_name' => $currentPlanet->getPlanetName()]) }}",
                            'class': "planetRenameOverlay"
                        });
                    }

                    var locaPremium = {!! json_encode([
                        'buildingHalfOverlay' => __('t_ingame.layout.premium_building_half'),
                        'buildingFullOverlay' => __('t_ingame.layout.premium_building_full'),
                        'shipsHalfOverlay'    => __('t_ingame.layout.premium_ships_half'),
                        'shipsFullOverlay'    => __('t_ingame.layout.premium_ships_full'),
                        'researchHalfOverlay' => __('t_ingame.layout.premium_research_half'),
                        'researchFullOverlay' => __('t_ingame.layout.premium_research_full'),
                    ]) !!};
                    var priceBuilding = 750;
                    var priceResearch = 750;
                    var priceShips = 750;
                    var loca = loca || {};
                    loca = $.extend({}, loca, {!! json_encode([
                        'error'                => __('t_ingame.shared.error'),
                        'errorNotEnoughDM'     => __('t_ingame.layout.loca_error_not_enough_dm'),
                        'notice'               => __('t_ingame.layout.loca_notice'),
                        'planetGiveupQuestion' => __('t_ingame.layout.loca_planet_giveup'),
                        'moonGiveupQuestion'   => __('t_ingame.layout.loca_moon_giveup'),
                    ]) !!});

                    function type() {
                        var destination = document.getElementById(textDestination[currentIndex]);
                        if (destination) {
                            if (textContent[currentIndex].substr(currentChar, 1) == "<" && linetwo != 1) {
                                while (textContent[currentIndex].substr(currentChar, 1) != ">") {
                                    currentChar++;
                                }
                            }
                            if (linetwo == 1) {
                                destination.innerHTML = textContent[currentIndex];
                                currentChar = destination.innerHTML = textContent[currentIndex].length + 1;
                            } else {
                                destination.innerHTML = textContent[currentIndex].substr(0, currentChar) + "_";
                                currentChar++;
                            }
                            if (currentChar > textContent[currentIndex].length) {
                                destination.innerHTML = textContent[currentIndex];
                                currentIndex++;
                                currentChar = 0;
                                if (currentIndex < textContent.length) {
                                    type();
                                }
                            } else {
                                setTimeout("type()", 15);
                            }
                        }
                    }

                    function planetRenamed(data) {
                        if (data["status"]) {
                            $("#planetNameHeader").html(data["newName"]);
                            reloadPage();
                            $(".overlayDiv.planetRenameOverlay").dialog('close');
                        }
                        errorBoxAsArray(data["errorbox"]);
                    }

                    function reloadPage() {
                        location.href = "{{ url()->current() }}";
                    }

                    var demolish_id;
                    var buildUrl;

                    function loadDetails(type) {
                        url = "{{ route('overview.index', ['ajax' => 1]) }}";
                        if (typeof (detailUrl) != 'undefined') {
                            url = detailUrl;
                        }
                        $.get(url, {type: type}, function (data) {
                            $("#detail").html(data);
                            $("#techDetailLoading").hide();
                            $("input[type='text']:first", document.forms["form"]).focus();
                            $(document).trigger("ajaxShowElement", (typeof techID === 'undefined' ? 0 : techID));
                        });
                    }

                    function sendBuildRequest(url, ev, showSlotWarning) {
                        console.debug("sendBuildRequest");
                        if (ev != undefined) {
                            var keyCode;
                            if (window.event) {
                                keyCode = window.event.keyCode;
                            } else if (ev) {
                                keyCode = ev.which;
                            } else {
                                return true;
                            }
                            console.debug("KeyCode: " + keyCode);
                            if (keyCode != 13 || $('#premiumConfirmButton')) {
                                return true;
                            }
                        }

                        function build() {
                            if (url == null) {
                                sendForm();
                            } else {
                                fastBuild();
                            }
                        }

                        if (url == null) {
                            fallBackFunc = sendForm;
                        } else {
                            fallBackFunc = build;
                            buildUrl = url;
                        }
                        if (showSlotWarning) {
                            build();
                        } else {
                            build();
                        }
                        return false;
                    }

                    function fastBuild() {
                        location.href = buildUrl;
                        return false;
                    }

                    function sendForm() {
                        document.form.submit();
                        return false;
                    }

                    function demolishBuilding(id, question) {
                        demolish_id = id;
                        question += "<br/><br/>" + $("#demolish" + id).html();
                        errorBoxDecision("Caution", "" + question + "", "yes", "No", demolishStart);
                    }

                    function demolishStart() {
                        window.location.replace("{{ route('resources.index', ['modus' => 3]) }}&token=9c8a2a05984ebfd30e88ea2fd9da03df&type=" + demolish_id);
                    }

                    var player = {hasCommander: false};
                    var localizedBBCode = {!! json_encode([
                        'bold'               => __('t_ingame.messages.bbcode_bold'),
                        'italic'             => __('t_ingame.messages.bbcode_italic'),
                        'underline'          => __('t_ingame.messages.bbcode_underline'),
                        'stroke'             => __('t_ingame.messages.bbcode_stroke'),
                        'sub'                => __('t_ingame.messages.bbcode_sub'),
                        'sup'                => __('t_ingame.messages.bbcode_sup'),
                        'fontColor'          => __('t_ingame.messages.bbcode_font_color'),
                        'fontSize'           => __('t_ingame.messages.bbcode_font_size'),
                        'backgroundColor'    => __('t_ingame.messages.bbcode_bg_color'),
                        'backgroundImage'    => __('t_ingame.messages.bbcode_bg_image'),
                        'tooltip'            => __('t_ingame.messages.bbcode_tooltip'),
                        'alignLeft'          => __('t_ingame.messages.bbcode_align_left'),
                        'alignCenter'        => __('t_ingame.messages.bbcode_align_center'),
                        'alignRight'         => __('t_ingame.messages.bbcode_align_right'),
                        'alignJustify'       => __('t_ingame.messages.bbcode_align_justify'),
                        'block'              => __('t_ingame.messages.bbcode_block'),
                        'code'               => __('t_ingame.messages.bbcode_code'),
                        'spoiler'            => __('t_ingame.messages.bbcode_spoiler'),
                        'moreopts'           => __('t_ingame.messages.bbcode_moreopts'),
                        'list'               => __('t_ingame.messages.bbcode_list'),
                        'hr'                 => __('t_ingame.messages.bbcode_hr'),
                        'picture'            => __('t_ingame.messages.bbcode_picture'),
                        'link'               => __('t_ingame.messages.bbcode_link'),
                        'email'              => __('t_ingame.messages.bbcode_email'),
                        'player'             => __('t_ingame.messages.bbcode_player'),
                        'item'               => __('t_ingame.messages.bbcode_item'),
                        'coordinates'        => __('t_ingame.messages.bbcode_coordinates'),
                        'preview'            => __('t_ingame.messages.bbcode_preview'),
                        'textPlaceHolder'    => __('t_ingame.messages.bbcode_text_ph'),
                        'playerPlaceHolder'  => __('t_ingame.messages.bbcode_player_ph'),
                        'itemPlaceHolder'    => __('t_ingame.messages.bbcode_item_ph'),
                        'coordinatePlaceHolder' => __('t_ingame.messages.bbcode_coord_ph'),
                        'charsLeft'          => __('t_ingame.messages.bbcode_chars_left'),
                        'colorPicker'        => ['ok' => __('t_ingame.messages.bbcode_ok'), 'cancel' => __('t_ingame.messages.bbcode_cancel'), 'rgbR' => 'R', 'rgbG' => 'G', 'rgbB' => 'B'],
                        'backgroundImagePicker' => ['ok' => __('t_ingame.messages.bbcode_ok'), 'repeatX' => __('t_ingame.messages.bbcode_repeat_x'), 'repeatY' => __('t_ingame.messages.bbcode_repeat_y')],
                    ]) !!}, itemNames = {
                        "090a969b05d1b5dc458a6b1080da7ba08b84ec7f": "Bronze Components Booster",
                        "e254352ac599de4dd1f20f0719df0a070c623ca8": "Bronze Fuel Booster",
                        "b956c46faa8e4e5d8775701c69dbfbf53309b279": "Bronze Materials Booster",
                        "3c9f85221807b8d593fa5276cdf7af9913c4a35d": "Bronze Components Booster",
                        "422db99aac4ec594d483d8ef7faadc5d40d6f7d3": "Silver Components Booster",
                        "118d34e685b5d1472267696d1010a393a59aed03": "Gold Components Booster",
                        "d3d541ecc23e4daa0c698e44c32f04afd2037d84": "Extra Shift Bronze",
                        "0968999df2fe956aa4a07aea74921f860af7d97f": "Extra Shift Gold",
                        "27cbcd52f16693023cb966e5026d8a1efbbfc0f9": "Extra Shift Silver",
                        "d9fa5f359e80ff4f4c97545d07c66dbadab1d1be": "Bronze Fuel Booster",
                        "e4b78acddfa6fd0234bcb814b676271898b0dbb3": "Silver Fuel Booster",
                        "5560a1580a0330e8aadf05cb5bfe6bc3200406e2": "Gold Fuel Booster",
                        "40f6c78e11be01ad3389b7dccd6ab8efa9347f3c": "Construction Crew Bronze",
                        "929d5e15709cc51a4500de4499e19763c879f7f7": "Construction Crew Gold",
                        "4a58d4978bbe24e3efb3b0248e21b3b4b1bfbd8a": "Construction Crew Silver",
                        "de922af379061263a56d7204d1c395cefcfb7d75": "Bronze Materials Booster",
                        "ba85cc2b8a5d986bbfba6954e2164ef71af95d4a": "Silver Materials Booster",
                        "05294270032e5dc968672425ab5611998c409166": "Gold Materials Booster",
                        "be67e009a5894f19bbf3b0c9d9b072d49040a2cc": "Bronze Outpost Plots",
                        "05ee9654bd11a261f1ff0e5d0e49121b5e7e4401": "Gold Outpost Plots",
                        "c21ff33ba8f0a7eadb6b7d1135763366f0c4b8bf": "Silver Outpost Plots",
                        "485a6d5624d9de836d3eb52b181b13423f795770": "Bronze Outpost Grant",
                        "45d6660308689c65d97f3c27327b0b31f880ae75": "Gold Outpost Grant",
                        "fd895a5c9fd978b9c5c7b65158099773ba0eccef": "Silver Outpost Grant",
                        "da4a2a1bb9afd410be07bc9736d87f1c8059e66d": "Research Grant Bronze",
                        "8a4f9e8309e1078f7f5ced47d558d30ae15b4a1b": "Research Grant Gold",
                        "d26f4dab76fdc5296e3ebec11a1e1d2558c713ea": "Research Grant Silver",
                        "16768164989dffd819a373613b5e1a52e226a5b0": "Bronze Building Plots",
                        "04e58444d6d0beb57b3e998edc34c60f8318825a": "Gold Building Plots",
                        "0e41524dc46225dca21c9119f2fb735fd7ea5cb3": "Silver Building Plots"
                    };
                    $(document).ready(function () {
                        initIndex();
                        initOverview();
                        initBuffBar();
                        tabletInitOverviewAdvice();

                        ogame.chat.showPlayerList('#chatBarPlayerList .cb_playerlist_box');
                        ogame.chat.showPlayerList('#sideBar');
                        var initChatAsyncInterval = window.setInterval(initChatAsync, 100);

                        function initChatAsync() {
                            if (ogame.chat.isLoadingPlayerList === false && ogame.chat.playerList !== null) {
                                clearInterval(initChatAsyncInterval);
                                ogame.chat.initChatBar(playerId);
                                ogame.chat.initChat(playerId, isMobile, {{ auth()->user()->alliance_id ?? 'null' }});
                                ogame.chat.updateCustomScrollbar($('.scrollContainer'));
                            }
                        }

                        $.ajaxSetup({
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        });

                        // Chat speech bubble icon now links to /chat page directly.
                    });</script>

                @yield('content')
            </div>
        </div>
    </div>
    <div id="sc-zoom" class="sc" hidden></div>
@endsection

@section('scripts')
    {{-- Contacts bar, only used by the scripts of the chat. --}}
    <div id="chatBar" hidden>
        <ul class="chat_bar_list">
            <li id="chatBarPlayerList" class="chat_bar_pl_list_item"><div class="cb_playerlist_box"></div></li>
        </ul>
    </div>
    <script type="text/javascript">
        @if (\Session::has('success'))
        $(document).ready(function () {
            fadeBox("{!! \Session::get('success') !!}", 0);
        });
        @endif
        @if (\Session::has('error'))
        $(document).ready(function () {
            fadeBox("{!! \Session::get('error') !!}", 1);
        });
        @endif
        @if (\Session::has('success_logout'))
        $(document).ready(function () {
            errorBoxNotify("Ok", "{!! \Session::get('success_logout') !!}", "Ok", redirectLogout);
        });
        @endif
    </script>


    <!-- #/MMO:NETBAR# -->
    <div id="decisionTB" style="display:none;">
        <div id="errorBoxDecision" class="errorBox TBfixedPosition">
            <div class="head"><h4 id="errorBoxDecisionHead">-</h4></div>
            <div class="middle">
                <span id="errorBoxDecisionContent">-</span>
                <div class="response">
                    <div style="float:left; width:180px;">
                        <a href="javascript:void(0);" class="yes"><span id="errorBoxDecisionYes">.</span></a>
                    </div>
                    <div style="float:left; width:180px;">
                        <a href="javascript:void(0);" class="no"><span id="errorBoxDecisionNo">.</span></a>
                    </div>
                    <br class="clearfloat"/>
                </div>
            </div>
            <div class="foot"></div>
        </div>
    </div>

    <div id="fadeBox" class="fadeBox fixedPostion" style="display:none;">
        <span id="fadeBoxStyle" class="success"></span>
        <p id="fadeBoxContent"></p>
    </div>

    <div id="notifyTB" style="display:none;">
        <div id="errorBoxNotify" class="errorBox TBfixedPosition">
            <div class="head"><h4 id="errorBoxNotifyHead">-</h4></div>
            <div class="middle">
                <span id="errorBoxNotifyContent">-</span>
                <div class="response">
                    <div>
                        <a href="javascript:void(0);" class="ok">
                            <span id="errorBoxNotifyOk">.</span>
                        </a>
                    </div>
                    <br class="clearfloat"/>
                </div>
            </div>
            <div class="foot"></div>
        </div>
    </div>
    <script type="text/javascript">var visibleChats = {"players": [], "associations": []};
        var bigChatLink = "{{ route('overview.index') }}";
        var locaKeys = {!! json_encode([
            'bold'               => __('t_ingame.messages.bbcode_bold'),
            'italic'             => __('t_ingame.messages.bbcode_italic'),
            'underline'          => __('t_ingame.messages.bbcode_underline'),
            'stroke'             => __('t_ingame.messages.bbcode_stroke'),
            'sub'                => __('t_ingame.messages.bbcode_sub'),
            'sup'                => __('t_ingame.messages.bbcode_sup'),
            'fontColor'          => __('t_ingame.messages.bbcode_font_color'),
            'fontSize'           => __('t_ingame.messages.bbcode_font_size'),
            'backgroundColor'    => __('t_ingame.messages.bbcode_bg_color'),
            'backgroundImage'    => __('t_ingame.messages.bbcode_bg_image'),
            'tooltip'            => __('t_ingame.messages.bbcode_tooltip'),
            'alignLeft'          => __('t_ingame.messages.bbcode_align_left'),
            'alignCenter'        => __('t_ingame.messages.bbcode_align_center'),
            'alignRight'         => __('t_ingame.messages.bbcode_align_right'),
            'alignJustify'       => __('t_ingame.messages.bbcode_align_justify'),
            'block'              => __('t_ingame.messages.bbcode_block'),
            'code'               => __('t_ingame.messages.bbcode_code'),
            'spoiler'            => __('t_ingame.messages.bbcode_spoiler'),
            'moreopts'           => __('t_ingame.messages.bbcode_moreopts'),
            'list'               => __('t_ingame.messages.bbcode_list'),
            'hr'                 => __('t_ingame.messages.bbcode_hr'),
            'picture'            => __('t_ingame.messages.bbcode_picture'),
            'link'               => __('t_ingame.messages.bbcode_link'),
            'email'              => __('t_ingame.messages.bbcode_email'),
            'player'             => __('t_ingame.messages.bbcode_player'),
            'item'               => __('t_ingame.messages.bbcode_item'),
            'coordinates'        => __('t_ingame.messages.bbcode_coordinates'),
            'preview'            => __('t_ingame.messages.bbcode_preview'),
            'textPlaceHolder'    => __('t_ingame.messages.bbcode_text_ph'),
            'playerPlaceHolder'  => __('t_ingame.messages.bbcode_player_ph'),
            'itemPlaceHolder'    => __('t_ingame.messages.bbcode_item_ph'),
            'coordinatePlaceHolder' => __('t_ingame.messages.bbcode_coord_ph'),
            'charsLeft'          => __('t_ingame.messages.bbcode_chars_left'),
            'colorPicker'        => ['ok' => __('t_ingame.messages.bbcode_ok'), 'cancel' => __('t_ingame.messages.bbcode_cancel'), 'rgbR' => 'R', 'rgbG' => 'G', 'rgbB' => 'B'],
            'backgroundImagePicker' => ['ok' => __('t_ingame.messages.bbcode_ok'), 'repeatX' => __('t_ingame.messages.bbcode_repeat_x'), 'repeatY' => __('t_ingame.messages.bbcode_repeat_y')],
        ]) !!};</script>
@endsection
