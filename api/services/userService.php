<?php
include_once("../repositories/userRepo.php");
include("../../shared/logger.php");
include_once("../models/userModels.php");


class UserService{
    private UserRepository $userRepo;
    public function __construct(UserRepository $userRepo){
        $this->userRepo = $userRepo;
    }

    public function createUser(UserSignUpModel $userData): bool{
        $result = $this->userRepo->create($userData);
        if(gettype($result) === 'string'){
            Logger::log("Error creating user: $result");
            return false;
        }
        return true;
    }

    public function updateUser(UserUpdateModel $userData): bool{
        $result =  $this->userRepo->update($userData);
        if(gettype($result) === 'string'){
            Logger::log("Error updating user: $result");
            return false;
        }
        return true;
    }

    public function deleteUser($id): bool{
        $result = $this->userRepo->delete($id);
        if(gettype($result) === 'string'){
            Logger::log("Error deleting user: $result");
            return false;
        }
        return true;
    }

    public function getUserById($id): UserModel|bool{
        $result = $this->userRepo->findById($id);
        if(gettype($result) === 'string'){
            Logger::log("Error finding user by ID: $result");
            return false;
        }
        return $result;
    }

    public function getUserByEmail($email): UserModel|bool{
        $result = $this->userRepo->findByEmail($email);
        if(gettype($result) === 'string'){
            Logger::log("Error finding user by email: $result");
            return false;
        }
        return $result;
    }
}

?>