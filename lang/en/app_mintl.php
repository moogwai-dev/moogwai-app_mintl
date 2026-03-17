<?php
// This file is part of Moogwai - private project

/**
 * Standard settings for local mintl.
 *
 * @package   app_mintl
 */

global $CFG;

$string['pluginname'] = 'Moogwai Internationalisation';
$string['privacy:reason'] = 'The app mintl does not store user related data';
$string['mintl:managetranslators'] = 'Can manage allowed translators for an area';
$string['mintl:managestrings'] = 'Can manage and update strings in an area';
$string['mintl:processarea'] = 'Can set an area processing task up';
$string['mintl:initarea'] = 'Can set an area initialisation task up';
$string['task_process_areas'] = 'Process areas Task';
$string['task_update_areas'] = 'Update areas Task';

$string['addtask'] = 'Add new task';
$string['apply'] = 'Apply';
$string['apply1step'] = 'Apply as contributor - Step {$a} - Choose scope';
$string['apply2step'] = 'Apply as contributor - Step {$a} - Choose area';
$string['apply3step'] = 'Apply as contributor - Step {$a} - Choose component';
$string['apply4step'] = 'Apply as contributor - Step {$a} - User data';
$string['apply5step'] = 'Apply as contributor - Step {$a} - Confirm';
$string['applyforcontributionrole'] = 'Apply for contributor role !';
$string['areamanagerroledesc'] = 'Role in charge to manage translator agreements on a specific area or language';
$string['areamanagerrolename'] = 'Localisation area manager';
$string['available'] = 'Available';
$string['checkoutdone'] = 'Checkout done.';
$string['checkouting'] = 'Checkouting...';
$string['checkoutinprogress'] = 'Checkout in progress...';
$string['configcountryflagapi'] = 'Country flag api';
$string['configcountryflagapi_desc'] = 'Base url of a country flag service';
$string['configcountryflagapikey'] = 'Country flag api key';
$string['configcountryflagapikey_desc'] = 'API Key to country flag service';
$string['configdeeplendpoint'] = 'DeepL translation API endpoint';
$string['configdeeplendpoint_desc'] = 'Endpoint to the API';
$string['configdeeplsecret'] = 'DeepL translation API secret';
$string['configdeeplsecret_desc'] = 'Secret to the Deepl API';
$string['configmoodlemajorversion'] = 'Moodle major version';
$string['configmoodlemajorversion_desc'] = 'Moodle major version (used for base langpack import, as X.Y)';
$string['confirmcheckin'] = 'Confirm checkin of changes';
$string['contribzone'] = 'Contributor zone';
$string['contribzone_help'] = 'Edit packs or components, and schedule new builds.';
$string['defaultlangareadesc'] = 'Language management area for {$a}';
$string['editing'] = 'Editing in progress...';
$string['export'] = 'Export';
$string['frontoffice'] = 'Mintl Front Office';
$string['globalsettings'] = 'Global settings';
$string['gotofront'] = 'Goto front office';
$string['import'] = 'Import';
$string['lang'] = 'Language';
$string['loadingrefstrings'] = 'Loading reference stringset';
$string['maxqueuereached'] = 'Procress queue is full. (Max processes = {$a})';
$string['modifiedno'] = 'Nothing has been modified';
$string['motivation'] = 'Motivation';
$string['motivation_help'] = 'Explain in a few words your motivation to apply...';
$string['mustchooseanoption'] = 'You must choose an option';
$string['notinitialized'] = 'Not initialized';
$string['packing'] = 'Packaging...';
$string['packing'] = 'Packing strings... ';
$string['prepared'] = 'Prepared';
$string['processing'] = 'Processing...';
$string['queuetask'] = 'Add task to queue';
$string['register'] = 'Sign up';
$string['retreived'] = 'Source retrieved';
$string['signup'] = 'Sign up';
$string['signupforlang'] = 'sign up for a contributor role !';
$string['tasklangcompileandrebuild'] = 'Language pack compile and rebuild';
$string['tasklanginit'] = 'Language pack initialisation';
$string['tasklangrebuild'] = 'Language pack rebuild';
$string['taskmodel'] = 'Task model';
$string['translatorroledesc'] = 'Role for translators and validators';
$string['translatorrolename'] = 'Translator';
$string['unavailable'] = 'Not Available';
$string['contributorsignupreceived'] = '
<p>Thank you for submitting. We will revise soon your appliance and will keep you inform of your admission.</p>
<p>In case your submission has been approved, you will receive an email notification with all information you need.</p>
';

$string['applyforarea_help'] = 'I apply to contribute to manage a <b>Language Area</b>, helping component contributors to register
and provide translations for their components and integrate them in the langage packs.';

$string['applyforcomponent_help'] = 'I apply to manage language versions of a single <b>Plugin or Component</b>, and import language translations when they exist.';

$string['contributorsignupwelcome'] = '
    <p>Hi and welcome to the language contributor inboarding process!</p>

    <p>If you already have an account on this platform, please <a href="{{{loginurl}}}">Log In</a> and
    come back to this screen. We already know you and can assign you the adequate permissions to operate
    your language pack scope.</p>

    <p>If not, this process will also collect account information to create a user account for you.</p>

    <p>Your account WILL NOT be created automatcally. We will revise your information and validate
    your account as soon as possible. Please leave a valid email information in case we need to contact you
    for deeper precisions and it will be used for account confirmation and delivering your credentials.</p>

    <p>Alternatively, you may signup with your Google account, then come back here to apply once logged in.</p>
';

$string['contributorapplywelcome'] = '
    <p>Hi and welcome to the language contributor inboarding process!</p>

    <p>We are up to assign you the adequate permissions to operate your language pack scope.</p>

';

$string['acceptance_text'] = '
    By clicking, i accept the terms of use of Moogwai/Mintl application and the GDPR statements that will
    make use of my personal data.
';

$string['mintlwelcometext'] = '
<p>Mintl is our application dedicated to manage internationalisation
of Moogwai langpacks. It will help generating and maintaining core
lang packs, but also contributed component languages.</p>
<p>Language packs are downloadable here directly to be deployed on 
Moogwai based applications and integrations.</p>
<p>Moogwai packs use <b>DeepL IA</b> driven translation services to complete missing
strings for supported languages. Registered language contributors will be 
able to supersede automatically generated strings.</p>
';

$string['taskstateinit'] = 'initialising...';
$string['taskstaterunning'] = 'Running...';
$string['taskstatepaused'] = 'Paused...';
$string['taskstatecomplete'] = 'Complete.';
$string['notasks'] = 'No tasks scheduled';
$string['moogwailangpacks'] = 'Moogwai Internationalization Lang Packages';
$string['mintlprocesses'] = 'Moogwai Internationalization Builds';
$string['reference'] = 'Reference';

$string['area'] = 'Area';
$string['plugin'] = 'Plugin';
$string['index'] = 'Mintl index';
$string['langpacks'] = 'Lang packs';
$string['processes'] = 'Build processes';
$string['contribs'] = 'Contributor zone';
$string['contributors'] = 'Contributor\'s Home';
$string['contribsfuture'] = '
    <p><b>Contributors</b> will be able to update lang files of their own plugins to
    append to the general string database.</p>
    <p>We will also let contributors propose alternate translations of strings in langpacks
    they do not manage, and possibly get their submissions accepted in official lang packs.</p>
    <p>As most of the new strings will be generated by DeepL IA translator, there may be some 
    semantic shift the IA does not control. Contributors will be aple to alter the generated result
    to propose better translations and override IA result.</p>
    <p>This will be one of our next "todo"</p>
';

// tasks
$string['initialize_string_refs_step'] = 'Initialize...';
$string['get_source_step'] = 'Get source...';
$string['load_strings_from_source_step'] = 'Load source...';
$string['get_missings_step'] = 'Resolve...';
$string['checkout_step'] = 'Checkout...';
$string['build_package_step'] = 'Build...';
$string['configdeeplcreditsbymonth'] = 'Montlhy <b>DeepL IA</b> Credits';
$string['processingfiles'] = 'Processing files...';
$string['guessingmissings'] = 'Guessing missing strings...';

$string['start'] = 'Start';
$string['resume'] = 'Resume';
$string['pause'] = 'Pause';
$string['playstep'] = 'Play step manually';
$string['skipstep'] = 'Skip this step';
$string['missingprocesserror'] = 'Get Missings stopped because of : {$a}.<br/>
The error may result of temporary constraints and processing will continue when respawned.<br/>
';

$string['source'] = 'Sourced: {$a}';
$string['ai'] = 'AI generated: {$a}';
$string['contrib'] = 'Contribs: {$a}';
$string['missing'] = 'Missing: {$a}';

// frontoffice

$string['mintlwelcome'] = 'Welcome to Moogwai Internationalisation Application !';
