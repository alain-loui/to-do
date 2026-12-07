<?php


class HttpError{
    public static function error($error, $message, $status, $details = array()): string{
        $data = array(
            "error" => $error,
            "message" => $message, 
            "status" => $status,
            "details" => $details
        );
        
        http_response_code($status);
        header('Content-Type: application/json');
        return json_encode($data);
        
    }

}

class HttpValidation{
    public static function validateEmptiness($inputData): array|null{
        $errosFound = array();
        foreach($inputData as $key => $value){
            if(empty($value)){
                $errosFound[] = "$key is required";
            }
        }
        if(!empty($errosFound)){
            return HttpError::error("Validation Error", "Invalid input data", 400, $errosFound);
        }
        return null;
    }

    public function validateEmail($email): array|null{
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            return HttpError::error("Validation Error", "Invalid email format", 400);
        }
        return null;
    }

    public function validatePassword($password): array|null{
        if(strlen($password) < 6){
            return HttpError::error("Validation Error", "Password must be at least 6 characters long", 400);
        }
        return null;
    }
}

class HttpResponse{
    public static function send($data, $status): void{
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}

?>