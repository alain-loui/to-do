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
            if(empty($value)) $errosFound[] = "$key is required";
        }
        if(!empty($errosFound)) return $errosFound;
        return null;
    }

    public static function validateEmail($email): string|null{
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) return "Invalid Email: Please provide a valid email address";
        return null;
    }

    public static function validatePassword($password): string|null{
        if(strlen($password) < 6) return "Invalid Password: Password must be at least 6 characters long";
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