<?php
include_once("../repositories/userRepo.php");
include("../../shared/logger.php");
include_once("../../shared/jwt.php");
include_once("../models/userModels.php");


class AuthService{
    private UserRepository $userRepo;
    private JWT $jwt;

    public function __construct(UserRepository $userRepo, JWT $jwt){
        $this->userRepo = $userRepo;
        $this->jwt = $jwt;
    }

    public function login(UserLoginModel $userData): string|bool{
        try{
            $user = $this->userRepo->findByEmail($userData->email);

            if(gettype($user) === 'string'){
                Logger::log("Error finding user by email: $user");
                return false;
            }

            if(empty($user)){
                return "User not found";
            }elseif($user && password_verify($userData->password, $user->passwordHash)){
                $payLoad = array(
                    "id" => $user->id,
                    "email" => $user->email,
                    "type" => "access",
                );
                $token = $this->jwt->encode($payLoad);
                return $this->jwt->issueRefreshCookie($payLoad, "refresh") ?? false;
            }else{
                Logger::log("Invalid password for user: " . $userData->email);
                return false;
            }
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function signUp(UserSignUpModel $userData): bool|string{
        try{
            $userData->passwordHash = password_hash($userData->password, PASSWORD_DEFAULT);
            $result = $this->userRepo->create($userData);
            if(gettype($result) === 'string'){
                Logger::log("Error signing up user: $result");
                return false;
            }
            return $result;
        }
        catch(Exception $e){
            return $e->getMessage();
        }
    }

    public function Logout($userId): bool{
        try{
            return $this->userRepo->removeUserToken($userId);
        }
        catch(Exception $e){
            return false;
        }
    }
}
?>