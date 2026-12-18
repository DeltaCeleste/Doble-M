<?php // Daniel
    header("Content-Type: application/json; charset=UTF-8");

    require_once __DIR__ . "/../utils/functions.php";


    if(isset($_GET['parent']) && isset($_GET['step'])){
        $parent = $_GET['parent'];
        $step = $_GET['step'];

        $result = isLastStep($parent,$step);

        if($result){
            echo json_encode(["success" => true, "code" => 0, "message" => "This is the last step"]);
        }
        else{
            echo json_encode(["success" => true, "code" => 1, "message" => "This is NOT the last step"]);
        }

    }
    else{
        echo json_encode(["success" => false, "code" => 100, "message" => "Missing variables"]);
    }
?>