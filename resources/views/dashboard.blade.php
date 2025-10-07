<x-app-layout>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    

    <div class="">

    <div class="schedule-ui">
        <div class="text-center space-y-2">
            <h1 class="text-3xl font-bold text-white tracking-wide">Oracle Primavera Cloud</h1>
            <p class="text-gray-400 text-sm">Select your workspace and project to publish schedule</p>
        </div>

        <div class="space-y-2">
            <label for="workspace" class="block text-sm font-medium text-gray-300">Workspace</label>
            <select id="workspace" name="workspace" class="w-full p-2 rounded-xl bg-gray-800 border border-gray-700 text-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 hover:bg-gray-750 transition">
                <option value="">Choose a workspace</option>
                <option value="workspace1">Workspace 1</option>
                <option value="workspace2">Workspace 2</option>
                <option value="workspace3">Workspace 3</option>
            </select>
        </div>

        <div class="space-y-2">
            <label for="project" class="mb-2 block text-sm font-medium text-gray-300">Project</label>
            <select id="project" name="project" class="w-full p-2 rounded-xl bg-gray-800 border border-gray-700 text-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 hover:bg-gray-750 transition">
                <option value="">Choose a project</option>
                <option value="projectA">Project A</option>
                <option value="projectB">Project B</option>
                <option value="projectC">Project C</option>
            </select>
        </div>

        <div class="flex justify-center pt-4">
            <button id="publishBtn" class="">
               Publish Schedule
            </button>
        </div>
    </div>



 

    </div>
    
</x-app-layout>

<style>
    .data-list-schedule {
        margin: 20px 0;
    }
        
    .box.active {
        background: #12b6b3;
        border: 1px solid #1e5764;
        color:#fff;

    }
    .box-content{
        display: none;
    }

    .box-content.active{
        display: block;
    }

    .day-box.active{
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
</style>
 <!-- <x-slot name="header">
        <h4 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Queue Worker Logs') }}
        </h4>
    </x-slot> -->