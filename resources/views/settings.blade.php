
@section('title', 'Publishing Settings')

<x-app-layout>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    
    <div class="loader-container">
        <div class="loader"></div>
    </div>
    <div class="">

    @php

        $days = ["MON", "TUE", "WED", "THU", "FRI", "SAT", "SUN"];

    @endphp
    <form id="frmSchedule">

        <div class="schedule-ui">

            
            <h5><i class="fa fa-cog"></i>  Publishing Settings</h5>
            <p class="text-gray-400 text-sm" style="
    font-size: 12px;
    padding: 10px 0;
">The Publishing Settings let you control how schedules are sent from OPC to ACC. You can choose to publish automatically on a daily or weekly basis, set a custom interval (such as specific days or hours), or disable automation and use manual publish with a “Publish Now” option. Changes apply immediately and give you flexibility to match your process.</p>
            <div id="msg-alert"></div>
            <!-- <div class="alert alert-success">
                <span class="fa fa-circle-check"></span>
                <span>Operation completed successfully!</span>
            </div>

            <div class="alert alert-danger">
                <span class="icon">⚠️</span>
                <span>Something went wrong. Please try again.</span>
            </div> -->
            <div class="space-y-2">
                <label for="workspace" class="block text-sm font-medium text-gray-300">Workspace</label>
                <select id="workspace" name="workspace" class="p-2 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm mt-1 block w-full">
                    <option value="">Loading...</option>
                </select>
            </div>

            <div class="space-y-2">
                <label for="project" class="mb-2 block text-sm font-medium text-gray-300">Project</label>
                <select id="project" name="project" class="p-2 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm mt-1 block w-full">
                    <option value="">Select a Workspace</option>
                </select>
            </div>

            <div class="list-box">
                <label class="box" data-setup='daily' for='daily'>
                    <input type="radio" id='daily' name='type' value='daily' class='radio'>
                    <i class="fa fa-clock"></i>
                    <span>Daily</span>
                </label>
                <label class="box" data-setup='weekly' for='weekly'>
                    <input type="radio" id='weekly' name='type' value='weekly' class='radio'>
                    <i class="fa fa-calendar"></i>
                    <span>Weekly</span>
                </label>
                <label class="box" data-setup='custom' for='custom'>
                    <input type="radio" name='type' id='custom' value='custom' class='radio'>
                    <i class="fa fa-puzzle-piece"></i>
                    <span>Custom</span>
                </label>
                <label class="box active" for='never'  data-setup='never'>
                    <input type="radio" id='never' name='type' value='never' class='radio'>
                    <i class="fa fa-ban"></i>
                    <span>Never</span>
                </label>
            </div>

            <form id='frmSchedule'>
                @csrf
                <div class="data-list-schedule">

                    <div class='box-content' data-step='daily'>
                        
                    </div>

                    <div class='box-content' data-step='weekly'>
                        <p class='text-gray-400 text-sm'><i class="fa fa-circle-info"></i> Day Release</p>
                        <div class='daily-box'>
                            <?php
                                foreach ($days as $day) {
                                    echo "<input type='radio' id='day-{$day}' class='radio day' name='day' value='{$day}'><label class='day-box' for='day-{$day}'>
                                            {$day}
                                        </label>";
                                }
                            ?>
                        </div>
                    </div>

                    <div class='box-content' data-step='custom'>
                        <p class='text-gray-400 text-sm'><i class="fa fa-circle-info"></i> Day Release</p>
                        <div class='daily-box'>
                            <?php
                                foreach ($days as $day) {
                                    echo "<input type='checkbox' id='days-{$day}' class='radio days' name='days[]' value='{$day}'><label class='day-box' for='days-{$day}'>
                                            {$day}
                                        </label>";
                                }
                            ?>
                        </div>
                    </div>
                    
                    <div class="time-box">
                        <p class='text-gray-400 text-sm'><i class="fa fa-circle-info" title="Set the daily publish time below. The schedule will be automatically published once at the selected time each day. You only need to set this once, and the system will handle the publishing for you."></i> Schedule Release Time </p>
                        <select  name="time-release" class="time p-2 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm mt-1 block w-full"></select>
                    </div>           
                </div>
                <div class="btn-list">
                    <button type="submit" class="btn">Save Settings</button>
                    <button id='publisNow' type="button" class="btn-manual btn"><i class="fa fa-chevron-circle-right"></i> Publish Now</button>
                </div>
            </form>
        </div>

    </form>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {


            $(".cim-close").click(function(){
                $(".cim-modal").removeClass("active");
            });


            $("#publisNow").click(function(){

                let $project = $("#project");

                if($project.val() == ""){

                    $("#msg-alert").empty();
                    let msg = "No Project Selected";
                    let alertBox = $(`
                        <div id="schedule-success-alert" class="alert alert-danger">
                            <span class="fa fa-circle-check"></span>
                            <span>${msg}</span>
                        </div>
                    `);
                    $("#msg-alert").append(alertBox);
                    setTimeout(function() {
                        $("#schedule-success-alert").fadeOut(500, function() {
                            $(this).remove();
                        });
                    }, 10000);
                    return; 
                }

                $(".cim-modal").addClass("active");
                
            })

            const $selects = $(".time");
            $(".time").append(`<option value="">Select a Time</option>`);
            for (let h = 0; h < 24; h++) {
                for (let m of [0, 30]) {
                    const hour = h.toString().padStart(2, "0");
                    const minute = m.toString().padStart(2, "0");
                    const time24 = `${hour}:${minute}`;
                    const ampm = h < 12 ? "AM" : "PM";
                    const hour12 = ((h + 11) % 12 + 1);
                    const label = `${hour12}:${minute.padStart(2, "0")} ${ampm}`;
                    $selects.append(`<option value="${time24}">${label}</option>`);
                }
            }
            const fetchWorkspace = () => {
                fetch("{{URL('/')}}/primavera/getworkspace")
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log("Workspace Data:", data);
                        data.projects.forEach(project => {
                            $('#workspace').append(
                                $('<option>', {
                                    value: project.workspaceId,
                                    text: project.workspaceName
                                })
                            );
                        });

                        $('#workspace').select2({
                            placeholder: "Select a Workspace",
                            allowClear: true,
                            width: "100%"
                        });
                    })
                    .catch(error => {
                        console.error("Error fetching workspace:", error);
                    });
            };

            const fetchProjects = (workspaceId) => {
                $(".loader-container").addClass("active");
                $('#project').html("<option>Loading...</option>");
                formReset();
                fetch(`{{URL('/')}}/primavera/getprojectbyworkspace/${workspaceId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        }
                        $(".loader-container").removeClass("active");
                        return response.json();
                    })
                    .then(data => {
                        $('#project').empty();
                        console.log(`Projects for workspace ${workspaceId}:`, data);
                        if (data.projects && data.projects.length > 0) {
                             $('#project').append(
                                $('<option>', {
                                    value: "",
                                    text: "Select Project"
                                })
                            );
                            data.projects.forEach(project => {
                                $('#project').append(
                                    $('<option>', {
                                        value: project.projectId,
                                        text: project.projectName
                                    })
                                );
                            });
                        }else{
                            $('#project').html("<option value=''>No Project</option>");
                        }
                        $('#project').select2({
                            placeholder: "Select a Project",
                            allowClear: true,
                            width: "100%"
                        });
                    })
                    .catch(error => {
                        console.error("Error fetching projects:", error);
                    });
            };

            fetchWorkspace();

            $('#workspace').on('change', function () {
                const selectedWorkspaceId = $(this).val();
                console.log("Selected Workspace ID:", selectedWorkspaceId);

                if (selectedWorkspaceId) {
                    fetchProjects(selectedWorkspaceId);
                }
            });


            const setupBoxes = $(".list-box .box");
            const contents = $(".data-list-schedule .box-content");

            setupBoxes.on("click", function () {
                const step = $(this).data("setup");
                setupBoxes.removeClass("active");
                $(this).addClass("active");
                contents.removeClass("active");
                $(`.box-content[data-step='${step}']`).addClass("active");

                $(".time-box").removeClass("active");
                if(step != "never"){
                    $(".time-box").addClass("active");
                }
            });


            function formReset(){
                $("[name='type'][value='never']").prop("checked", true);
                $("[name='type'][value='never']").parent(".box").trigger("click");
                $(`.days`).prop("checked",false);
                $(`.day`).prop("checked",false);
                $("[name='time-release']").val("").trigger("change");
            }

            $('#project').change(function(){
                formReset();
                if($(this).val() == ""){
                    return;
                }
                fetchSchedule($(this).val());
            })


            $("#frmSchedule").submit(function(e) {
                $(".loader-container").addClass("active");
                e.preventDefault();
                $.post("{{ url('/schedules/store') }}", $(this).serialize())
                    .done(function(response) {
                        $("#msg-alert").empty();
                        let msg = response.message;
                        let alertBox = $(`
                            <div id="schedule-success-alert" class="alert alert-success">
                                <span class="fa fa-circle-check"></span>
                                <span>${msg}</span>
                            </div>
                        `);
                        $("#msg-alert").append(alertBox);
                        setTimeout(function() {
                            $("#schedule-success-alert").fadeOut(500, function() {
                                $(this).remove();
                            });
                        }, 10000);
                    })
                    .fail(function(xhr) {
                        $("#msg-alert").empty();
                        if (xhr.status === 422) { // Laravel validation error
                            let errors = xhr.responseJSON.errors;
                            let errorList = "<ul>";
                            $.each(errors, function(key, messages) {
                                $.each(messages, function(_, msg) {
                                    errorList += `<li>${msg}</li>`;
                                });
                            });
                            errorList += "</ul>";
                            $("#msg-alert").append(`
                                <div id="schedule-error-alert" class="alert alert-danger">
                                    <span class="fa fa-circle-xmark"></span>
                                    ${errorList}
                                </div>
                            `);
                        } else {
                            $("#msg-alert").append(`
                                <div id="schedule-error-alert" class="alert alert-danger">
                                    <span class="fa fa-circle-xmark"></span>
                                    <span>Something went wrong. Please try again.</span>
                                </div>
                            `);
                        }
                        setTimeout(function() {
                            $("#schedule-error-alert").fadeOut(500, function() {
                                $(this).remove();
                            });
                        }, 10000);
                    }).always(function() {
                    $(".loader-container").removeClass("active"); // ✅ hide loader
                });
            });

            function fetchSchedule(projectId) {
                $(".loader-container").addClass("active");
                $.get("{{ url('/schedules/fetch') }}", { project_id: projectId })
                    .done(function(response) {
                        if (response.success) {
                            let data = response.data;
                            $(".day-box input[type=radio], .day-box input[type=checkbox]").prop("checked", false);
                            $(".box").removeClass("active");
                            $("[name='type'][value='" + data.type + "']").prop("checked", true);
                            $("[name='type'][value='" + data.type + "']").parent(".box").trigger("click");
                            if (data.time) {
                                $("[name='time-release']").val(data.time.substring(0,5)); // keep HH:mm
                            }
                            if (data.type === "weekly" && data.days.length > 0) {
                                   let day = data.days[0].day.substring(0,3).toUpperCase();
                                   console.log(day)
                                $("input[value='" + day+ "'].day ").prop("checked", true);
                            }
                            if (data.type === "custom" && data.days.length > 0) {
                                data.days.forEach(d => {
                                   let day = d.day.substring(0,3).toUpperCase();
                                   console.log(day)

                                    $(`[value="${day}"].days`).prop("checked", true);
                                });
                            }
                        }
                    })
                    .fail(function() {
                        $("#msg-alert").empty().append(`
                            <div class="alert alert-danger">
                                <span class="fa fa-circle-xmark"></span>
                                <span>Failed to load schedule. Please try again.</span>
                            </div>
                        `);
                    }).always(function() {
                    $(".loader-container").removeClass("active"); // ✅ hide loader
                });
            }

            $("#confirm-publish").click(function(){
                $(".cim-modal").removeClass("active");
                $(".loader-container").addClass("active");
                $.post("{{ url('/schedules/publish/manual') }}", 
                    {
                        projectId:$("#project").val(),
                        _token: $('meta[name="csrf-token"]').attr('content')
                    })
                    .done(function(response) {
                        $("#msg-alert").empty();
                        let msg = response.message;
                        let alertBox = $(`
                            <div id="schedule-success-alert" class="alert alert-success">
                                <span class="fa fa-circle-check"></span>
                                <span>${msg}</span>
                            </div>
                        `);
                        $("#msg-alert").append(alertBox);
                        setTimeout(function() {
                            $("#schedule-success-alert").fadeOut(500, function() {
                                $(this).remove();
                            });
                        }, 10000);
                    })
                    .fail(function(xhr) {
                        $("#msg-alert").empty();
                        let alertBox = $(`
                            <div id="schedule-success-alert" class="alert alert-danger">
                                <span class="fa fa-circle-check"></span>
                                <span>${xhr.responseJSON.message}</span>
                            </div>
                        `);
                        $("#msg-alert").append(alertBox);
                        setTimeout(function() {
                            $("#schedule-success-alert").fadeOut(500, function() {
                                $(this).remove();
                            });
                        }, 10000);
                    }).always(function() {
                        $(".loader-container").removeClass("active");
                    });
            })


        });


    </script>

    </div>

    <div id="cim-modal" class="cim-modal">
        <div class="cim-modal-content">
            <div class="cim-modal-header">
                <h2>⚠️ Confirmation</h2>
                <span class="cim-modal-close cim-close" >×</span>
            </div>
            <div class="cim-modal-body">
                <p>Are you want to publish?</p>
            </div>
            <div class="cim-modal-footer">
                <button class='cim-close'>Close</button>
                <button class="confirm" id="confirm-publish">Confirm</button>
            </div>
        </div>
    </div>
        
</x-app-layout>

<style>
    .time-box{
        display: none;
    }

    .time-box.active{
        display: block;
    }
    .radio{
        display: none;
    }
    .alert {
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        margin: 10px 0;
        display: flex;
        align-items: center;
        gap: 8px;
        color: #f1f1f1;
    }

    .alert-success {
        background: rgba(34, 197, 94, 0.15); /* soft green bg */
        border: 1px solid #22c55e;
        color: #4ade80;
    }

    /* Danger alert */
    .alert-danger {
        background: rgba(239, 68, 68, 0.15); /* soft red bg */
        border: 1px solid #ef4444;
        color: #f87171;
    }
    /* Base select box (single + multiple) */
    .select2-container--default .select2-selection--single,
    .select2-container--default .select2-selection--multiple {
        padding: 0.5rem; /* p-2 */
        border-width: 1px;
        border-color: rgb(209 213 219); /* border-gray-300 */
        border-radius: 0.375rem; /* rounded-md */
        background-color: rgb(255 255 255); /* default white */
        color: rgb(17 24 39); /* text-gray-900 */
        box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); /* shadow-sm */
        width: 100%;
    }

    .dark .select2-container--default .select2-selection--single,
    .dark .select2-container--default .select2-selection--multiple {
        border-color: rgb(55 65 81); /* dark:border-gray-700 */
        background-color: rgb(17 24 39); /* dark:bg-gray-900 */
        color: rgb(209 213 219); /* dark:text-gray-300 */
        height: 44px;
    }

    /* Placeholder text */
    .select2-container--default .select2-selection__placeholder {
        color: rgb(156 163 175); /* text-gray-400 */
    }

    /* Rendered text */
    .select2-container--default .select2-selection__rendered {
        color: inherit; /* follow light/dark */
    }

    /* Dropdown menu */
    .select2-dropdown {
        margin-top: 0.25rem; /* mt-1 */
        border-radius: 0.375rem;
        border: 1px solid rgb(209 213 219); /* border-gray-300 */
        background-color: rgb(255 255 255);
        box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    }

    .dark .select2-dropdown {
        border-color: rgb(55 65 81); /* dark:border-gray-700 */
        background-color: rgb(17 24 39); /* dark:bg-gray-900 */
        color: rgb(209 213 219); /* dark:text-gray-300 */
    }

    /* Options */
    .select2-container--default .select2-results__option {
        padding: 0.5rem;
        cursor: pointer;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #f5f5f5;
        line-height: 28px;
    }

    /* Hover option */
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: rgb(79 70 229); /* bg-indigo-600 */
        color: white;
    }

    /* Selected option */
    .select2-container--default .select2-results__option[aria-selected="true"] {
        background-color: rgb(99 102 241); /* bg-indigo-500 */
        color: white;
    }

    /* Search input inside dropdown */
    .select2-container--default .select2-search--dropdown .select2-search__field {
        padding: 0.5rem;
        border: 1px solid rgb(209 213 219); /* border-gray-300 */
        border-radius: 0.375rem;
        width: 100%;
        background-color: white;
        color: rgb(17 24 39);
    }

    .dark .select2-container--default .select2-search--dropdown .select2-search__field {
        border-color: rgb(55 65 81); /* dark:border-gray-700 */
        background-color: rgb(31 41 55); /* dark:bg-gray-800 */
        color: rgb(229 231 235); /* dark:text-gray-200 */
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #9ca3af;
    }

    .select2-container--default .select2-results__option--selected {
        background-color: #4c5058;
    }
    form#frmSchedule {
        max-width: 100%;
        margin: 20px;
    }
    .schedule-ui{
        position: relative;
        max-width: 100%;
    }
    .data-list-schedule {
        margin: 20px 0;
    }
        
    .box.active {
        background: #95a5a6;
        border: 1px solid #95a5a6;
        color:#fff;
    }
    .box-content{
        display: none;
    }

    .box-content.active{
        display: block;
    }

    .radio:checked + .day-box{
        color:#fff;
        border: 1px solid #fff;
        
    }
    .day-box:not(.active):hover,
    .box:not(.active):hover{
        color:#fff;
        border: 1px solid #c9c5c5ff;
        cursor:pointer;
    }
    .list-box {
        display: flex;
        gap: 10px;
        margin: 20px 0;
    }
    .box{
        color:#838282;

    }
    .box i {
        display: block;
        text-align: center;
        width: 100%;
    }

    .box span {
        font-size: 12px;
    }

    .box {
        width: 70px;
        height: 70px;
        padding: 13px;
        background: #111827;
        text-align: center;
        border: 1px solid #838282;
        border-radius: 10px;
    }
    .schedule-ui {
        width: 600px;
        margin: 0;
        margin: 0 auto;
        background: #1f2937;
        padding: 30px 20px;
        margin-top: 20px;
        border-radius: 5px;
    }

    button#publishBtn {
        background: #c82121;
        width: 100%;
        padding: 10px;
        border-radius: 5px;
    }

    .space-y-2 label {
        margin: 10px 0;
        color: #a7a7a7;
        color: rgb(156 163 175 / var(--tw-text-opacity, 1));
    }

    .btn{
        padding: 8px 5px;
        background: #c82121;
        min-width: 120px;
        padding: 10px;
        border-radius: 5px;
    }

    .day-box {
        width: 40px;
        background: #111827;
        color: #838282;
        height: 40px;
        font-size: 12px;
        display: flex;
        justify-content: center;
        align-items: center;
        border: 1px solid #474747;
        border-radius: 4px;
    }

    .daily-box {
        display: flex;
        gap: 5px;
        margin: 10px 0;
    }
     button.btn-manual {
        background: #111827;
    }
    .btn-list {
        display: flex;
        justify-content: space-between;
    }

    button.btn-manual {
        background: #16a085;
    }

    .loader-container {
        position: absolute;
        top: 0;
        right: 0;
        z-index: 999;
        width: 100%;
        height: 100%;
        display: none;
        justify-content: center;
        align-items: center;
        color: #fff;
        background: rgba(0,0,0,0.5);
    }

    .loader-container.active{
        display: flex;
    }

    .loader {
        width: 80px;
        aspect-ratio: 1;
        display:grid;
        -webkit-mask: conic-gradient(from 15deg,#0000,#000);
        animation: l26 1s infinite steps(12);
    }
    .loader,
    .loader:before,
    .loader:after{
    background:
        radial-gradient(closest-side at 50% 12.5%,
        #f03355 96%,#0000) 50% 0/20% 80% repeat-y,
        radial-gradient(closest-side at 12.5% 50%,
        #f03355 96%,#0000) 0 50%/80% 20% repeat-x;
    }
    .loader:before,
    .loader:after {
        content: "";
        grid-area: 1/1;
        transform: rotate(30deg);
    }
    .loader:after {
        transform: rotate(60deg);
    }

    @keyframes l26 {
        100% {transform:rotate(1turn)}
    }

    .cim-modal {
        display: none; 
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.6);
        align-items: center;
        justify-content: center;
        z-index: 9999;
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
    }

    .cim-modal.active{
        display: flex;
    }
    .cim-modal-content {
        background: #1e1e1e;
        color: #f5f5f5;
        width: 90%;
        max-width: 500px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.7);
        padding: 20px;
        animation: fadeIn 0.3s ease;
    }

    .cim-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #333;
        padding-bottom: 10px;
    }
    .cim-modal-header h2 {
        margin: 0;
        font-size: 20px;
    }
    .cim-modal-close {
        cursor: pointer;
        font-size: 24px;
        color: #aaa;
    }
    .cim-modal-close:hover {
        color: #fff;
    }

    /* Body */
    .cim-modal-body {
        margin: 20px 0;
        color: #ccc;
    }

    /* Footer */
    .cim-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .cim-modal-footer button {
        background: #333;
        color: #f5f5f5;
        border: none;
        padding: 8px 14px;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .cim-modal-footer button:hover {
        background: #444;
    }
    .cim-modal-footer .confirm {
        background: #2563eb;
    }
    .cim-modal-footer .confirm:hover {
        background: #1d4ed8;
    }

    

    /* Fade-in animation */
    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }


</style>
 <!-- <x-slot name="header">
        <h4 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Queue Worker Logs') }}
        </h4>
    </x-slot> -->