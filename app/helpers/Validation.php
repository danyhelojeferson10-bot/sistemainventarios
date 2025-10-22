<?php
/**
 * Clase Validation
 * Proporciona funcionalidades de validación de datos
 */

class Validation {
    private $errors = [];
    
    /**
     * Valida que un campo no esté vacío
     */
    public function required($field, $value, $message = null) {
        if (empty(trim($value))) {
            $this->errors[$field] = $message ?: "El campo {$field} es obligatorio.";
        }
        return $this;
    }
    
    /**
     * Valida la longitud mínima de un campo
     */
    public function minLength($field, $value, $min, $message = null) {
        if (strlen($value) < $min) {
            $this->errors[$field] = $message ?: "El campo {$field} debe tener al menos {$min} caracteres.";
        }
        return $this;
    }
    
    /**
     * Valida la longitud máxima de un campo
     */
    public function maxLength($field, $value, $max, $message = null) {
        if (strlen($value) > $max) {
            $this->errors[$field] = $message ?: "El campo {$field} no puede tener más de {$max} caracteres.";
        }
        return $this;
    }
    
    /**
     * Valida formato de email
     */
    public function email($field, $value, $message = null) {
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?: "El campo {$field} debe ser un email válido.";
        }
        return $this;
    }
    
    /**
     * Valida que el valor sea numérico
     */
    public function numeric($field, $value, $message = null) {
        if (!is_numeric($value)) {
            $this->errors[$field] = $message ?: "El campo {$field} debe ser un número.";
        }
        return $this;
    }
    
    /**
     * Valida que el valor sea un entero
     */
    public function integer($field, $value, $message = null) {
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            $this->errors[$field] = $message ?: "El campo {$field} debe ser un número entero.";
        }
        return $this;
    }
    
    /**
     * Valida valor mínimo
     */
    public function min($field, $value, $min, $message = null) {
        if (is_numeric($value) && $value < $min) {
            $this->errors[$field] = $message ?: "El campo {$field} debe ser mayor o igual a {$min}.";
        }
        return $this;
    }
    
    /**
     * Valida valor máximo
     */
    public function max($field, $value, $max, $message = null) {
        if (is_numeric($value) && $value > $max) {
            $this->errors[$field] = $message ?: "El campo {$field} debe ser menor o igual a {$max}.";
        }
        return $this;
    }
    
    /**
     * Valida que el valor esté en una lista de opciones
     */
    public function inArray($field, $value, $options, $message = null) {
        if (!in_array($value, $options)) {
            $this->errors[$field] = $message ?: "El campo {$field} contiene un valor no válido.";
        }
        return $this;
    }
    
    /**
     * Valida formato de teléfono peruano
     */
    public function phone($field, $value, $message = null) {
        if (!empty($value)) {
            // Permitir formatos: 999999999, +51999999999, 999-999-999
            $pattern = '/^(\+51)?[9][0-9]{8}$|^[0-9]{3}-[0-9]{3}-[0-9]{3}$|^[0-9]{9}$/';
            if (!preg_match($pattern, str_replace([' ', '-', '(', ')'], '', $value))) {
                $this->errors[$field] = $message ?: "El campo {$field} debe ser un teléfono válido.";
            }
        }
        return $this;
    }
    
    /**
     * Valida DNI peruano
     */
    public function dni($field, $value, $message = null) {
        if (!empty($value)) {
            if (!preg_match('/^[0-9]{8}$/', $value)) {
                $this->errors[$field] = $message ?: "El campo {$field} debe ser un DNI válido (8 dígitos).";
            }
        }
        return $this;
    }
    
    /**
     * Valida RUC peruano
     */
    public function ruc($field, $value, $message = null) {
        if (!empty($value)) {
            if (!preg_match('/^[0-9]{11}$/', $value)) {
                $this->errors[$field] = $message ?: "El campo {$field} debe ser un RUC válido (11 dígitos).";
            }
        }
        return $this;
    }
    
    /**
     * Valida que un valor sea único en una tabla
     */
    public function unique($field, $value, $table, $column, $excludeId = null, $message = null) {
        if (!empty($value)) {
            $db = new Database();
            $query = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
            $params = [$value];
            
            if ($excludeId) {
                $query .= " AND id != ?";
                $params[] = $excludeId;
            }
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $this->errors[$field] = $message ?: "El campo {$field} ya está en uso.";
            }
        }
        return $this;
    }
    
    /**
     * Valida confirmación de contraseña
     */
    public function matches($field, $value, $matchField, $matchValue, $message = null) {
        if ($value !== $matchValue) {
            $this->errors[$field] = $message ?: "El campo {$field} no coincide con {$matchField}.";
        }
        return $this;
    }
    
    /**
     * Valida formato de código de producto
     */
    public function productCode($field, $value, $message = null) {
        if (!empty($value)) {
            // Formato: LL-AR15-2025 (2-4 letras, guión, 2-6 caracteres alfanuméricos, guión, 2-6 caracteres alfanuméricos)
            $pattern = '/^[A-Z]{2,4}-[A-Z0-9]{2,6}-[0-9]{2,6}$/';
            if (!preg_match($pattern, strtoupper($value))) {
                $this->errors[$field] = $message ?: "El campo {$field} debe tener el formato correcto (ej: LL-AR15-2025).";
            }
        }
        return $this;
    }
    
    /**
     * Verifica si hay errores de validación
     */
    public function hasErrors() {
        return !empty($this->errors);
    }
    
    /**
     * Obtiene todos los errores
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Obtiene el primer error
     */
    public function getFirstError() {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
    
    /**
     * Obtiene error específico de un campo
     */
    public function getError($field) {
        return $this->errors[$field] ?? null;
    }
    
    /**
     * Limpia todos los errores
     */
    public function clearErrors() {
        $this->errors = [];
        return $this;
    }
    
    /**
     * Valida un array de datos con reglas
     */
    public static function validate($data, $rules) {
        $validator = new self();
        
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? '';

            foreach ($fieldRules as $rule => $params) {
                // Si la clave es numérica, la regla está en $params
                if (is_numeric($rule)) {
                    if (is_array($params)) {
                        // Si $params es array, el primer elemento es la regla
                        $rule = array_shift($params);
                    } else {
                        // Si $params es string, es la regla sin parámetros
                        $rule = $params;
                        $params = [];
                    }
                } else {
                    // La clave es la regla, $params son los parámetros
                    if (!is_array($params)) {
                        $params = [$params];
                    }
                }

                // Asegurarse de que $rule es un string
                if (!is_string($rule)) {
                    error_log("Validation error: rule must be string, " . gettype($rule) . " given");
                    continue;
                }

                // Llamar al método de validación correspondiente
                if (method_exists($validator, $rule)) {
                    call_user_func_array([$validator, $rule], array_merge([$field, $value], $params));
                }
            }
        }
        
        return $validator;
    }
}