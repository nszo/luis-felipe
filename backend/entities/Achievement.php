<?php
/**
 * ACHIEVEMENT ENTITY - Entidad para logros
 *
 * Cada propiedad pública se convierte automáticamente en una columna de la tabla
 */

class Achievement {
    /**
     * ID único del logro (clave primaria, auto-incremento)
     * @type int primary auto_increment
     */
    public $id;

    /**
     * ID del usuario propietario
     * @type int not null
     */
    public $userId;

    /**
     * Tipo de logro
     * @type varchar(50) not null
     */
    public $type;

    /**
     * Título del logro
     * @type varchar(100) not null
     */
    public $title;

    /**
     * Descripción del logro
     * @type text
     */
    public $description;

    /**
     * Datos del logro en JSON
     * @type json
     */
    public $data;

    /**
     * Fecha de obtención del logro
     * @type timestamp default current_timestamp
     */
    public $earnedAt;

    /**
     * Obtiene el nombre de la tabla correspondiente a esta entidad
     */
    public static function getTableName() {
        return 'achievements';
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
}
