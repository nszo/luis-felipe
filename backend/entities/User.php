<?php
/**
 * USER ENTITY - Entidad para usuarios
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class User {
    /**
     * ID único del usuario (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * Nombre de usuario único
     * @type varchar(50) not null unique
     */
    public $username;

    /**
     * Email único del usuario
     * @type varchar(255) not null unique
     */
    public $email;

    /**
     * Contraseña hasheada del usuario
     * @type varchar(255) not null
     */
    public $password;

    /**
     * Nombre del usuario
     * @type varchar(50) not null
     */
    public $firstName;

    /**
     * Apellido del usuario
     * @type varchar(50) not null
     */
    public $lastName;

    /**
     * Rol del usuario en el sistema
     * @type enum('admin','user') default 'user'
     */
    public $role;

    /**
     * Estado del usuario
     * @type enum('active','inactive','suspended') default 'active'
     */
    public $status;

    /**
     * Configuraciones del usuario en JSON
     * @type json
     */
    public $settings;

    /**
     * Estadísticas del usuario en JSON
     * @type json
     */
    public $stats;

    /**
     * Fecha de creación del usuario
     * @type timestamp default current_timestamp
     */
    public $createdAt;

    /**
     * Fecha de última actualización
     * @type timestamp default current_timestamp on update current_timestamp
     */
    public $updatedAt;

    /**
     * Obtiene el nombre de la tabla correspondiente a esta entidad
     */
    public static function getTableName() {
        return 'users';
    }

    /**
     * Constructor opcional para inicializar propiedades
     */
    public function __construct($data = []) {
        foreach ($data as $property => $value) {
            if (property_exists($this, $property)) {
                $this->$property = $value;
            }
        }
    }

    /**
     * Convierte la entidad a array
     */
    public function toArray() {
        $reflection = new ReflectionClass($this);
        $properties = $reflection->getProperties(ReflectionProperty::IS_PUBLIC);

        $data = [];
        foreach ($properties as $property) {
            $data[$property->getName()] = $this->{$property->getName()};
        }

        return $data;
    }

    /**
     * Métodos de ejemplo para CRUD (opcionales)
     */
    public function save() {
        // Lógica para guardar en BD
        // Implementar según necesidades
    }

    public static function find($id) {
        // Lógica para buscar por ID
        // Implementar según necesidades
    }

    public static function findByEmail($email) {
        // Lógica para buscar por email
        // Implementar según necesidades
    }
}
