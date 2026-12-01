<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Tasks extends MY_Controller {

    public $data;

    public function __construct()
    {
        parent::__construct();
        $this->data['controller']   = str_replace("-","",$this->uri->segment(1,"dashboard"));
        $this->data['method']       = $this->uri->segment(2,"index");
        $this->load->model("Tasks_model");
        $this->data['perms']['add'] = $this->accesscontrol_model->authorised("tasks","add");
        $this->data['perms']['edit'] = $this->accesscontrol_model->authorised("tasks","edit");
        $this->data['perms']['view'] = $this->accesscontrol_model->authorised("tasks","view");
        $this->data['perms']['delete'] = $this->accesscontrol_model->authorised("tasks","delete");
        $this->data['perms']['import'] = $this->accesscontrol_model->authorised("tasks","import");

        $this->data['qs'] = $_SERVER["QUERY_STRING"];

        // $this->data['companyInfo'] = $this->system_model->getCompanyInfo();
    }

    public function add()
    {
        //Access Control
        if(!isAuthorised(get_class(),"add")) return false;

        //Breadcrumbs
        $this->mybreadcrumb->add('Tasks', base_url('tasks/listing'));
        $this->mybreadcrumb->add('Add', base_url('tasks/add'));
        $this->data['breadcrumbs'] = $this->mybreadcrumb->render();

        $this->load->model('Customers_model');
        $this->data['customers'] = $this->Customers_model->lookup();

        if(!empty($this->input->get('project_id')))
        {
            $this->load->model('Projects_model');
            $this->data['projects'] = $this->Projects_model->fetchSingleById($this->input->get('project_id'));
        }

        if(!empty($this->input->get('sprint_id')))
        {
            $this->load->model('Sprints_model');
            $this->data['sprints'] = $this->Sprints_model->fetchSingleById($this->input->get('sprint_id'));
        }

        // Load meeting note if converting from meeting note
        $this->data['meeting_note'] = null;
        if(!empty($this->input->get('meeting_note_id')))
        {
            $this->load->model('Meeting_note_model');
            $this->data['meeting_note'] = $this->Meeting_note_model->get_note($this->input->get('meeting_note_id'));
        }

        $this->load->model("Developers_model");
        $this->data['developers'] = $this->Developers_model->lookup();

        $this->data["content"]=$this->load->view("/tasks/add",$this->data,true);
        $this->load->view("/layouts/default",$this->data);   
    }

    public function import()
    {
        //Access Control
        if(!isAuthorised(get_class(),"import")) return false;

        //Breadcrumbs
        $this->mybreadcrumb->add('Tasks', base_url('tasks/listing'));
        $this->mybreadcrumb->add('Add', base_url('tasks/add'));
        $this->data['breadcrumbs'] = $this->mybreadcrumb->render();

        $this->load->model('Customers_model');
        $this->data['customers'] = $this->Customers_model->lookup();

        $this->load->model('Projects_model');
        $this->data['projects'] = $this->Projects_model->lookup();

        $this->load->model('Sprints_model');
        $this->data['sprints'] = $this->Sprints_model->lookup();

        $this->data["content"]=$this->load->view("/tasks/import",$this->data,true);
        $this->load->view("/layouts/default",$this->data);   
    }

    public function upload_file()
    {
        //Access Control
        if(!isAuthorised(get_class(),"add")) return false;

        $selected_sprint_id = $this->input->post('selected_sprint_id');
        $result = $this->Tasks_model->upload_file($selected_sprint_id);
        echo json_encode(array(
            'result'    =>  true,
            'data'      =>  $result
        ));
        // $this->Tasks_model-parseUploadedFile($result->full_path);
        // redirect(base_url("tasks/listing?customer_id=".$this->input->post("customer_id")."&project_id=".$this->input->post("project_id")."&sprint_id=".$this->input->post("sprint_id")));
    }

    public function process_import()
    {
        //Access Control
        if(!isAuthorised(get_class(),"add")) return false;
        $rawData = file_get_contents('php://input');
        $data = json_decode($rawData, true); // true = associative array
        // debug($data);
        $this->Tasks_model->process_import($data);

        // redirect(base_url("tasks/listing?customer_id=".$this->input->post("customer_id")."&project_id=".$this->input->post("project_id")."&sprint_id=".$this->input->post("sprint_id")));
    }

    public function edit()
    {
        //Access Control 
        if(!isAuthorised(get_class(),"edit")) return false;

        $task_uuid = $this->input->get("task_uuid");
        $this->data['task'] = $this->Tasks_model->fetchSIngle($task_uuid);
        if (empty($this->data['task'])) {
            $closed = $this->Tasks_model->fetchSingle($task_uuid, true);
            if (!empty($closed)) {
                flashInfo("Task " . $closed->task_ref . " is closed. Reopen it to edit.");
                redirect(base_url("tasks/view?task_uuid=" . urlencode($task_uuid)));
            }
            flashDanger("Task not found. It may have been deleted.");
            redirect(base_url("tasks/listing"));
        }

        $this->data['task_poll_snapshot'] = $this->Tasks_model->getAdminTaskPollSnapshot($task_uuid);

        $this->data['progress'] = ($this->data['task']->progress == 0) ? "bg-danger" : (($this->data['task']->progress == 100) ? "bg-success" : "bg-warning");

        //Breadcrumbs
        $this->mybreadcrumb->add('Tasks', base_url('tasks/listing'));
        $this->mybreadcrumb->add('Edit', base_url('tasks/edit'));
        $this->data['breadcrumbs'] = $this->mybreadcrumb->render();

        $this->load->model('Customers_model');
        $this->data['customers'] = $this->Customers_model->lookup();

        $this->load->model('Projects_model');
        $this->data['projects'] = $this->Projects_model->lookup();

        $this->load->model('Sprints_model');
        $this->data['sprints'] = $this->Sprints_model->lookup();

        // $this->load->model('Users_model');
        // $this->data['users'] = $this->Users_model->lookup();

        $this->load->model("Developers_model");
        $this->data['developers'] = $this->Developers_model->lookup();

        // $this->loadStyleSheet("node_modules/lightbox2/dist/css/lightbox.min.css");
        // $this->loadScript("node_modules/lightbox2/dist/js/lightbox.min.js");

        $this->data["content"]=$this->load->view("/tasks/edit",$this->data,true);
        $this->load->view("/layouts/default",$this->data);   
    }

    public function view()
    {
        //Access Control 
        if(!isAuthorised(get_class(),"view")) return false;

        $task_uuid = $this->input->get("task_uuid");
        $this->data['task'] = $this->Tasks_model->fetchSIngle($task_uuid, true); // closed tasks can be viewed
        if (empty($this->data['task'])) {
            flashDanger("Task not found. It may have been deleted.");
            redirect(base_url("tasks/listing"));
        }

        $this->data['task_poll_snapshot'] = $this->Tasks_model->getAdminTaskPollSnapshot($task_uuid);

        //Breadcrumbs
        $this->mybreadcrumb->add('Tasks', base_url('tasks/listing'));
        $this->mybreadcrumb->add('Edit', base_url('tasks/edit'));
        $this->data['breadcrumbs'] = $this->mybreadcrumb->render();

        $this->load->model('Customers_model');
        $this->data['customers'] = $this->Customers_model->lookup();

        $this->load->model('Projects_model');
        $this->data['projects'] = $this->Projects_model->lookup();

        $this->load->model('Users_model');
        $this->data['users'] = $this->Users_model->lookup();

        $this->load->model('Timesheets_model');
        $this->data['timesheets'] = !empty($this->data['task']->id)
            ? $this->Timesheets_model->getByTaskId($this->data['task']->id)
            : [];

        // $this->loadStyleSheet("node_modules/lightbox2/dist/css/lightbox.min.css");
        // $this->loadScript("node_modules/lightbox2/dist/js/lightbox.min.js");
        $this->data['page_title'] = "View Task";

        $this->data["content"]=$this->load->view("/tasks/view",$this->data,true);
        $this->load->view("/layouts/default",$this->data);   
    }

    public function listing()
    {
        //Access Control        
        if(!isAuthorised(get_class(),"listing")) return false;

        //Breadcrumbs
        $this->mybreadcrumb->add('Tasks', base_url('tasks/listing'));
        $this->data['breadcrumbs'] = $this->mybreadcrumb->render();
        $this->data['page_title'] = "Tasks List";

        $customer_id = $this->input->get('customer_id');
        $project_id = $this->input->get('project_id');
        $sprint_id = $this->input->get('sprint_id');
        $stage = json_decode($this->input->get('stage'));
        $assigned_to = $this->input->get('assigned_to');
        $order_by = $this->input->get('order_by');
        $order_dir = $this->input->get('order_dir');
        $notes_only = $this->input->get('notes_only');
        $search_text = $this->input->get('search_text');
        $work_type = $this->input->get('work_type');
        $source = $this->input->get('source');
        $billable = $this->input->get('billable');
        $closed_filter = $this->input->get('closed_filter');
        if (!in_array($closed_filter, array('open', 'closed', 'all'), true)) {
            $closed_filter = 'open';
        }
        $this->data['closed_filter'] = $closed_filter;

        $page = $this->uri->segment(3);
        $per_page = (!empty($this->input->get("display"))) ? $this->input->get("display") : $this->system_model->getParam("rows_per_page");
        $this->data['tasks'] = $this->Tasks_model->fetchAll($customer_id,$project_id,$sprint_id,$stage,$assigned_to,$order_by,$order_dir,$page,$per_page,"",$notes_only,$search_text,false,$work_type,$source,$billable,$closed_filter);
        $total_rows = $this->Tasks_model->totalRows($customer_id,$project_id,$sprint_id,$stage,$assigned_to,$order_by,$order_dir,$notes_only,$search_text,$work_type,$source,$billable,$closed_filter);
        $this->data['total_rows'] = $total_rows;
        $this->data['total_estimated_hours'] = $this->Tasks_model->sumEstimatedHoursForListing(
            $customer_id,
            $project_id,
            $sprint_id,
            $stage,
            $assigned_to,
            $notes_only,
            $search_text,
            $work_type,
            $source,
            $billable,
            $closed_filter
        );
        $this->data['sprint_client_notify'] = ['mode' => 'none', 'total' => 0];
        if (!empty($sprint_id)) {
            $this->data['sprint_client_notify'] = $this->Tasks_model->getSprintClientNotifyState($sprint_id);
        }
        $this->data['client_recipient_emails'] = [];
        if (!empty($customer_id)) {
            $this->data['client_recipient_emails'] = $this->Tasks_model->getCustomerAccessEmails($customer_id);
        }
        $this->data['pagination'] = getPagination("tasks/listing",$total_rows,$per_page);

        if(!empty($customer_id)){
            if(isset($this->data['tasks'][0]->company_name)) $this->data['page_title'] .= " - " . $this->data['tasks'][0]->company_name;
        }
        if(!empty($project_id)){
            if(isset($this->data['tasks'][0]->project_name)) $this->data['page_title'] .= " - " . $this->data['tasks'][0]->project_name;
        }
        if(!empty($sprint_id)){
            if(isset($this->data['tasks'][0]->sprint_name)) $this->data['page_title'] .= " - " . $this->data['tasks'][0]->sprint_name;
        }

        $this->load->model('Users_model');
        $this->data['users'] = $this->Users_model->lookup();

        $this->load->model('Developers_model');
        $this->data['developers'] = $this->Developers_model->lookup();

        $this->load->model('Customers_model');
        $this->data['customers'] = $this->Customers_model->lookup();

        $this->load->model('Projects_model');
        $this->data['projects'] = $this->Projects_model->lookup($customer_id);

        $this->load->model('Sprints_model');
        $this->data['sprints'] = $this->Sprints_model->lookup2($project_id);
        $this->data['active_sprint_counts'] = $this->Sprints_model->activeCountByCustomer();
        $this->data['task_counts'] = $this->Tasks_model->countByCustomer($closed_filter);

        $this->data['stages'] = ['new','in_progress','testing','staging','validated','completed','on_hold','stopped'];

        $this->data["content"]=$this->load->view("/tasks/listing",$this->data,true);
        $this->load->view("/layouts/default",$this->data);   
    }

    public function email()
    {
        $customer_id = $this->input->get('customer_id');
        $project_id = $this->input->get('project_id');
        $sprint_id = $this->input->get('sprint_id');
        $customer_email = trim((string)$this->input->get('customer_email'));
        $stage = json_decode($this->input->get('stage'));
        $assigned_to = $this->input->get('assigned_to');
        $order_by = $this->input->get('order_by');
        $order_dir = $this->input->get('order_dir');
        $output = $this->input->get('output');
        $type = $this->input->get('type');
        $notify_mode = trim((string)$this->input->get('notify_mode'));
        $closed_filter = $this->input->get('closed_filter');
        if (!in_array($closed_filter, array('open', 'closed', 'all'), true)) {
            $closed_filter = 'open';
        }
        if (!in_array($notify_mode, array('staging_validation', 'completed_update'), true)) {
            $notify_mode = '';
        }

        $link = "";
        $linkLabel = "";
        // if( ($isCustomer == 0) && ($isDeveloper == 0) && ($isUser == 0) ){
        //     $link = "";
        //     $linkLabel = "";
        // }else
        if($type == 'developer'){
            $link = "portal/developers/signin";
            $linkLabel = "Developer's Portal";
        }elseif($type == 'customer'){
            $link = "portal/customers/signin";
            $linkLabel = "Customer's Portal";
        }
        //     if($isCustomer > 0){
        //         $link = "portal/customers/signin";
        //         $linkLabel = "Customer's Portal";
        //     }elseif($isDeveloper > 0){
        //         $link = "portal/developers/signin";
        //         $linkLabel = "Developer's Portal";
        //     }elseif($isUser > 0){
        //         $link = "users/signin";
        //         $linkLabel = "Task Manager";
        //     }
        // }
        
        // else{
        //     $link = "";
        //     $linkLabel = "";
        // }
        // $email = $this->db->query("select t.name task_name, t.task_number, s.name sprintName, p.name projectName, c.company_name, c.email from tasks t 
        //                     join sprints s on s.id = t.sprint_id 
        //                     join projects p on p.id = s.project_id 
        //                     join customers c on c.customer_id = p.customer_id 
        //                     where c.customer_id = $customer_id")->result();

        $tasks = $this->Tasks_model->fetchAll($customer_id,$project_id,$sprint_id,$stage,$assigned_to,$order_by,$order_dir,1,1,$output,'','',false,'','','',$closed_filter);
        // debug($tasks);
        // debug($this->data['tasks']);

        if(!empty($output)){
            $emails = [];
            foreach (preg_split('/[\s,;]+/', $customer_email) as $item) {
                $item = trim((string)$item);
                if ($item !== '' && filter_var($item, FILTER_VALIDATE_EMAIL)) {
                    $emails[strtolower($item)] = $item;
                }
            }
            if (empty($emails)) {
                return;
            }
            $this->load->model("Email_model3");
            $this->load->model("system_model");

            $subject = "Task List Progress";
            $sprintName = (isset($tasks[0]) && isset($tasks[0]->sprint_name)) ? trim((string)$tasks[0]->sprint_name) : '';
            $projectName = (isset($tasks[0]) && isset($tasks[0]->project_name)) ? trim((string)$tasks[0]->project_name) : '';
            $scopeParts = [];
            if ($projectName !== '') $scopeParts[] = $projectName;
            if ($sprintName !== '') $scopeParts[] = $sprintName;
            $scope = empty($scopeParts) ? '' : ' [' . implode(' / ', $scopeParts) . ']';
            if ($notify_mode === 'staging_validation') {
                $subject = "Validation Requested: Sprint tasks at staging" . $scope;
            } elseif ($notify_mode === 'completed_update') {
                $subject = "Sprint update: All tasks completed" . $scope;
            }

            $emailData = [
                'tasks'     =>  $tasks,
                'logo'      =>  $this->system_model->getParam("logo"),
                'link'      =>  base_url($link)."?email=",
                'link_label'=>  $linkLabel,
                'notify_mode' => $notify_mode
            ];
            foreach ($emails as $email) {
                $emailData['link'] = base_url($link) . "?email=" . rawurlencode($email);
                $content = $this->load->view("_email/header",$emailData, true);
                $content .= $this->load->view("_email/taskListToClient",$emailData, true);
                $content .= $this->load->view("_email/footer",[], true);
            // $path = realpath(".");
            // $h = fopen($path . "/data/taskListSent_".date('YmdHis').".html",'w');
            // if($h){
            //     fwrite($h,$content);
            //     fclose($h);    
            // }else{
            //     die('cannot create file');
            // }
                $this->Email_model3->save($email,$subject,$content);
            }
        }
    }

    public function save()
    {
        //Access Control
        if(!isAuthorised(get_class(),"add")) return false;

        $this->load->model("files_model");

        //check for any file to delete
        $deleted_images_json = (empty($this->input->post('deleted_images'))) ? [] : $this->input->post('deleted_images');
        $deleted_images = json_decode($deleted_images_json);
        $deleted_files_for_email = [];
        if(!empty($deleted_images)){
            foreach($deleted_images as $image){
                $fileRow = $this->db->select('file_name, thumb_name')->from('task_images')->where('id', (int) $image)->get()->row();
                if ($fileRow) {
                    $deleted_files_for_email[] = [
                        'file_name'  => $fileRow->file_name,
                        'thumb_name' => $fileRow->thumb_name,
                    ];
                }
                $this->files_model->deleteFile($image);
                $this->db->where("id",$image)->delete("task_images");
            }
        }

        $uploadedFiles = [];
        if($_FILES['file1']['error'] == 0) $uploadedFiles[] = $this->files_model->uploadImage("file1","uploads/tasks/",['width'=>200,'height'=>200,'thumb_name'=>'thumb']);
        if($_FILES['file2']['error'] == 0) $uploadedFiles[] = $this->files_model->uploadImage("file2","uploads/tasks/",['width'=>200,'height'=>200,'thumb_name'=>'thumb']);
        if($_FILES['file3']['error'] == 0) $uploadedFiles[] = $this->files_model->uploadImage("file3","uploads/tasks/",['width'=>200,'height'=>200,'thumb_name'=>'thumb']);
        if($_FILES['file4']['error'] == 0) $uploadedFiles[] = $this->files_model->uploadImage("file4","uploads/tasks/",['width'=>200,'height'=>200,'thumb_name'=>'thumb']);
        if($_FILES['file5']['error'] == 0) $uploadedFiles[] = $this->files_model->uploadImage("file5","uploads/tasks/",['width'=>200,'height'=>200,'thumb_name'=>'thumb']);

        $data = $this->input->post();
        $data['_email_deleted_files'] = $deleted_files_for_email;
        $response = $this->Tasks_model->save($data,$uploadedFiles);
        if($response['result']== false){
            flashDanger($response['reason']);
            redirect(base_url("tasks/listing?".$this->input->post('qs')));
            return;
        }
        if(!empty($this->input->post('add_more'))){
            flashSuccess("Task ".$data['task_number']." has been added successfully");
            redirect(base_url("tasks/add?customer_id=".$this->input->post("customer_id")."&sprint_id=".$this->input->post("sprint_id")."&project_id=".$this->input->post("project_id").'&add_more=1'));
        }else{
            flashSuccess("Task ".$data['task_number']." has been added successfully");
            redirect(base_url("tasks/listing?".$this->input->post('qs')));
        }
        
    }

    public function move_stage()
    {
        //Access Control
        if(!isAuthorised(get_class(),"add")) return false;

        $data = $this->input->post();
        $response = $this->Tasks_model->move_stage($data);
        if($response['result']== false){
            flashDanger($response['reason']);
            redirect(base_url("tasks/listing?".$this->input->post('qs')));
            return;
        }
        flashSuccess("Task ".$data['task_number']." stage has been updated successfully");
        redirect(base_url("tasks/listing?".$this->input->post('qs')));
        
    }

    /**
     * JSON snapshot for live updates while admin has task edit/view open.
     */
    public function taskPoll()
    {
        $this->load->model('accesscontrol_model');
        $can = $this->accesscontrol_model->authorised('tasks', 'view');
        if ($can == 0) {
            $can = $this->accesscontrol_model->authorised('tasks', 'edit');
        }
        if ($can == 0) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['result' => false, 'reason' => 'Forbidden']));
            return;
        }
        $uuid = $this->input->get('task_uuid');
        if ($uuid === null || $uuid === '') {
            echo json_encode(['result' => false, 'reason' => 'Missing task_uuid']);
            exit;
        }
        $snap = $this->Tasks_model->getAdminTaskPollSnapshot($uuid);
        if ($snap === false) {
            echo json_encode(['result' => false, 'reason' => 'Not found']);
            exit;
        }
        echo json_encode(['result' => true, 'snapshot' => $snap]);
        exit;
    }

    public function saveNote()
    {
        //Access Control
        if(!isAuthorised(get_class(),"view")) return false;

        $data = $this->input->post();

        $response = $this->Tasks_model->saveNote($data);
        if($response['result']== false){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  $response['reason']
            ));
            exit;
        }
        echo json_encode(array(
            "result"    =>  true
        ));
        exit;
    }

    public function deleteNote()
    {
        $this->load->model("Notes_model");
        $note_id = $this->input->post('note_id');
        $affected_rows = $this->Notes_model->deleteNote($note_id,'user');
        echo json_encode(array(
            "result"    =>  true,
            "affected_rows" =>  $affected_rows
        ));
        exit;
    }

    public function outOfScope()
    {
        $this->load->model("Notes_model");
        $note_id = $this->input->post('note_id');
        $affected_rows = $this->Notes_model->outOfScope($note_id);
        echo json_encode(array(
            "result"    =>  true,
            "affected_rows" =>  $affected_rows
        ));
        exit;
    }

    public function loadNotes()
    {
        $task_id = $this->input->post('task_id');
        $this->data['notes'] = $this->Tasks_model->loadNotes($task_id);
        echo json_encode(array(
            "result"    =>  true,
            "user_id"   =>  $_SESSION['user_id'],
            "notes"     =>  $this->data['notes']
        ));
        exit;
    }

    public function delete()
    {
        //Access Control
        if(!isAuthorised(get_class(),"delete")) return false;

        $uuid = $this->input->post('uuid');
        $affected_rows = $this->Tasks_model->delete($uuid);

        echo json_encode(array(
            "result"    =>  true,
            "affected_rows" =>  $affected_rows
        ));
    }

    public function deleteMultiple()
    {
        //Access Control
        if(!isAuthorised(get_class(),"delete")) return false;

        $taskIds = $this->input->post('taskIds');
        $affected_rows = $this->Tasks_model->deleteMultiple($taskIds);

        echo json_encode(array(
            "result"    =>  true,
            "affected_rows" =>  $affected_rows
        ));
    }

    public function closeMultiple()
    {
        //Access Control
        if(!isAuthorised(get_class(),"delete")) return false;

        $taskIds = $this->input->post('taskIds');
        $affected_rows = $this->Tasks_model->closeMultiple($taskIds);

        echo json_encode(array(
            "result"    =>  true,
            "affected_rows" =>  $affected_rows
        ));
    }

    public function assignUser()
    {
        try {
            $userId = $this->input->post("userId");
            $taskId = $this->input->post("taskId");
            
            if(empty($userId) || empty($taskId)) {
                echo json_encode(array(
                    "result"    =>  false,
                    "reason"    =>  'Missing required parameters'
                ));
                return;
            }
            
            $result = $this->Tasks_model->assignUser($userId,$taskId);
            if($result) {
                echo json_encode(array(
                    "result"    =>  true
                ));
            }else{
                echo json_encode(array(
                    "result"    =>  false,
                    "reason"    =>  'User is already assigned to this task'
                ));
            }
        } catch (Exception $e) {
            log_message('error', 'Error in assignUser: ' . $e->getMessage());
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'An error occurred while assigning the user'
            ));
        }
        
    }

    public function assignUsers()
    {
        $userIds = $this->input->post("userIds");
        $taskIds = $this->input->post("taskIds");
        $customerId = $this->input->post("customerId");
        $projectId = $this->input->post("projectId");
        $sprintId = $this->input->post("sprintId");

        $this->Tasks_model->assignUsers($userIds,$taskIds,$customerId,$projectId,$sprintId);

        echo json_encode(array(
            "result"    =>  true
        ));

    }

    public function removeUser()
    {
        $userId = $this->input->post("userId");
        $taskId = $this->input->post("taskId");
        $check = $this->db->select("count(1) as ct")->from("task_user")->where(array('task_id'=>$taskId,'user_id'=>$userId))->get()->row()->ct;

        if($check == 0){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'Cannot remove user since user is not assigned to this task'
            ));

        }else{
            $this->db->where(array(
                "task_id"   =>  $taskId,
                "user_id"   =>  $userId
            ));
            $this->db->delete("task_user");
            echo json_encode(array(
                "result"    =>  true
            ));

            $this->load->model("Email_model3");
            $this->load->model("Tasks_model");
            $this->load->model("system_model");

            $user = $this->db->select("email, name")->from("users")->where("id",$userId)->get()->row();
            $task = $this->Tasks_model->getSingleById($taskId);

            $emailData = [
                'user'      =>  $user,
                'task'      =>  $task,
                'logo'      =>  $this->system_model->getParam("logo"),
                'link'      =>  "",
                'link_label'=>  ""
            ];

            $content = $this->load->view("_email/header",$emailData, true);
            $content .= $this->load->view("_email/userHasBeenRemovedTask",$emailData, true);
            $content .= $this->load->view("_email/footer",[], true);
            $this->Email_model3->save($user->email,"You have been removed from a task",$content);
        }
    }

    public function bulkChangeStage()
    {
        $stage = $this->input->post("stage");
        $taskIds = $this->input->post("taskIds");

        if(empty($stage)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Stage Selected'
            ));
            exit;
        }

        if(empty($taskIds)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Task(s) Selected'
            ));
            exit;
        }

        $this->Tasks_model->bulkChangeStage($taskIds,$stage);

        echo json_encode(array(
            "result"    =>  true
        ));
        exit;


    }

    public function bulkChangeSprint()
    {
        $sprintId = $this->input->post("sprintId");
        $taskIds = $this->input->post("taskIds");

        if(empty($sprintId)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Sprint Selected'
            ));
            exit;
        }

        if(empty($taskIds)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Task(s) Selected'
            ));
            exit;
        }

        $out = $this->Tasks_model->bulkChangeSprint($taskIds,$sprintId);
        if (is_array($out) && empty($out['result'])) {
            echo json_encode([
                'result' => false,
                'reason' => $out['reason'] ?? 'Could not move tasks to this sprint.',
            ]);
            exit;
        }

        echo json_encode(array(
            "result"    =>  true
        ));
        exit;


    }

    public function bulkSetDueDate()
    {
        $dueDate = $this->input->post("dueDate");
        $taskIds = $this->input->post("taskIds");

        if(empty($dueDate)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Due Date Selected'
            ));
            exit;
        }

        if(empty($taskIds)){
            echo json_encode(array(
                "result"    =>  false,
                "reason"    =>  'No Task(s) Selected'
            ));
            exit;
        }

        $this->Tasks_model->bulkSetDueDate($taskIds,$dueDate);

        echo json_encode(array(
            "result"    =>  true
        ));
        exit;


    }

    public function reopenMultiple()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        $this->Tasks_model->reopenMultiple($taskIds);

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkSetWorkType()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        $workType = $this->input->post("work_type");

        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        $allowed = array("", "development", "maintenance", "support", "bugfix", "other");
        if (!in_array((string) $workType, $allowed, true)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "Invalid work type",
            ));
            exit;
        }

        $this->Tasks_model->bulkSetWorkType($taskIds, $workType === "" ? null : $workType);

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkSetBillable()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        $mode = $this->input->post("billable_mode");

        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        if (!in_array($mode, array("0", "1", "unset"), true)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "Invalid billable option",
            ));
            exit;
        }

        $billable = ($mode === "unset") ? null : (bool) (int) $mode;
        $this->Tasks_model->bulkSetBillable($taskIds, $billable);

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkEstimatedHours()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        $mode = $this->input->post("mode");
        $hours = $this->input->post("hours");

        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        if (!in_array($mode, array("set", "add"), true)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "Invalid mode",
            ));
            exit;
        }

        if ($mode === "add") {
            if ($hours === null || $hours === "" || !is_numeric($hours) || (float) $hours < 0) {
                echo json_encode(array(
                    "result" => false,
                    "reason" => "Enter a valid number of hours to add",
                ));
                exit;
            }
        }

        if ($mode === "set" && $hours !== null && $hours !== "" && (!is_numeric($hours) || (float) $hours < 0)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "Enter a valid number of hours, or leave empty to clear",
            ));
            exit;
        }

        $this->Tasks_model->bulkSetEstimatedHours($taskIds, $mode, $hours);

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkClearDueDate()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        $this->Tasks_model->bulkClearDueDate($taskIds);

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkRemoveAssignees()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        $removeAll = ($this->input->post("removeAll") === "1" || $this->input->post("removeAll") === 1
            || $this->input->post("removeAll") === true);
        $userIds = $this->input->post("userIds");

        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        if (!$removeAll) {
            if (empty($userIds) || !is_array($userIds)) {
                echo json_encode(array(
                    "result" => false,
                    "reason" => "Select at least one user to remove, or choose remove all",
                ));
                exit;
            }
        }

        $this->Tasks_model->bulkRemoveAssignees($taskIds, $removeAll, is_array($userIds) ? $userIds : array());

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function bulkSetSection()
    {
        if (!isAuthorised(get_class(), "edit")) {
            return false;
        }

        $taskIds = $this->input->post("taskIds");
        $section = $this->input->post("section");

        if (empty($taskIds)) {
            echo json_encode(array(
                "result" => false,
                "reason" => "No Task(s) Selected",
            ));
            exit;
        }

        $this->Tasks_model->bulkSetSection($taskIds, $section !== null ? (string) $section : "");

        echo json_encode(array(
            "result" => true,
        ));
        exit;
    }

    public function index()
    {
        $this->listing();
    }

    public function getMaxTaskNumberBySprintId()
    {
        $sprint_id = $this->input->post("sprint_id");
        $tn = $this->db->query("SELECT MAX(task_number) as tn FROM tasks WHERE sprint_id = '$sprint_id' AND status = 1")->row()->tn;
        echo json_encode(array(
            'result'    =>  true,
            'maxTaskNumber' =>  incrementTaskNumber($tn)
        ));
        exit;
    }

}
