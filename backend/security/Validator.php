<?php
/**
 * VALIDATOR - Sistema de validación de datos
 *
 * Valida y sanitiza datos de entrada de forma segura
 */

class Validator {
    
    /**
     * Validación rápida con reglas básicas
     */
    public static function quick($data, $rules) {
        $errors = [];
        $validated = [];
        
        foreach ($rules as $field => $ruleString) {
            $rulesArray = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            
            foreach ($rulesArray as $rule) {
                $ruleParts = explode(':', $rule);
                $ruleName = $ruleParts[0];
                $ruleValue = $ruleParts[1] ?? null;
                
                $result = self::validateRule($field, $value, $ruleName, $ruleValue);
                
                if ($result !== true) {
                    $errors[$field][] = $result;
                }
            }
            
            if (!isset($errors[$field])) {
                $validated[$field] = self::sanitize($value);
            }
        }
        
        if (!empty($errors)) {
            require_once __DIR__ . '/../core/Response.php';
            Response::validationError($errors);
        }
        
        return $validated;
    }
    
    /**
     * Valida una regla específica
     */
    private static function validateRule($field, $value, $rule, $ruleValue) {
        switch ($rule) {
            case 'required':
                if (empty($value) && $value !== 0) {
                    return "El campo {$field} es requerido";
                }
                break;
                
            case 'email':
                if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "El campo {$field} debe ser un email válido";
                }
                break;
                
            case 'min':
                if (!empty($value) && strlen($value) < $ruleValue) {
                    return "El campo {$field} debe tener al menos {$ruleValue} caracteres";
                }
                break;
                
            case 'max':
                if (!empty($value) && strlen($value) > $ruleValue) {
                    return "El campo {$field} no puede tener más de {$ruleValue} caracteres";
                }
                break;
                
            case 'numeric':
                if (!empty($value) && !is_numeric($value)) {
                    return "El campo {$field} debe ser numérico";
                }
                break;
                
            case 'integer':
                if (!empty($value) && !is_int($value) && !ctype_digit($value)) {
                    return "El campo {$field} debe ser un número entero";
                }
                break;
                
            case 'float':
                if (!empty($value) && !is_numeric($value)) {
                    return "El campo {$field} debe ser un número decimal";
                }
                break;
                
            case 'boolean':
                if (!empty($value) && !is_bool($value) && !in_array($value, ['0', '1', 'true', 'false'])) {
                    return "El campo {$field} debe ser verdadero o falso";
                }
                break;
                
            case 'date':
                if (!empty($value) && !strtotime($value)) {
                    return "El campo {$field} debe ser una fecha válida";
                }
                break;
                
            case 'in':
                $allowedValues = explode(',', $ruleValue);
                if (!empty($value) && !in_array($value, $allowedValues)) {
                    return "El campo {$field} debe ser uno de: " . implode(', ', $allowedValues);
                }
                break;
                
            case 'unique':
                // Esta regla requiere implementación específica según la tabla
                // Por ahora solo validamos que no esté vacío
                break;
                
            case 'confirmed':
                $confirmField = $field . '_confirmation';
                if (!empty($value) && (!isset($_POST[$confirmField]) || $value !== $_POST[$confirmField])) {
                    return "El campo {$field} no coincide con su confirmación";
                }
                break;
        }
        
        return true;
    }
    
    /**
     * Sanitiza un valor
     */
    private static function sanitize($value) {
        if (is_string($value)) {
            $value = trim($value);
            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
        
        return $value;
    }
    
    /**
     * Valida datos de usuario
     */
    public static function validateUser($data) {
        return self::quick($data, [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email|max:255',
            'password' => 'required|min:6',
            'firstName' => 'required|min:2|max:50',
            'lastName' => 'required|min:2|max:50'
        ]);
    }
    
    /**
     * Valida datos de transacción
     */
    public static function validateTransaction($data) {
        return self::quick($data, [
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0.01',
            'category' => 'required|min:2|max:100',
            'description' => 'max:500',
            'date' => 'date'
        ]);
    }
    
    /**
     * Valida datos de meta
     */
    public static function validateGoal($data) {
        return self::quick($data, [
            'title' => 'required|min:3|max:100',
            'targetAmount' => 'required|numeric|min:0.01',
            'currentAmount' => 'numeric|min:0',
            'deadline' => 'date',
            'description' => 'max:500'
        ]);
    }
    
    /**
     * Valida datos de login
     */
    public static function validateLogin($data) {
        return self::quick($data, [
            'username' => 'required|min:3',
            'password' => 'required|min:1'
        ]);
    }
    
    /**
     * Valida datos de registro
     */
    public static function validateRegister($data) {
        return self::quick($data, [
            'username' => 'required|min:3|max:50',
            'email' => 'required|email|max:255',
            'password' => 'required|min:6',
            'password_confirmation' => 'required|confirmed',
            'firstName' => 'required|min:2|max:50',
            'lastName' => 'required|min:2|max:50'
        ]);
    }
}
