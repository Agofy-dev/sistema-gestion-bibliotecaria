# Plan: Corrección de FormRequest Classes

## Resumen
Auditar y corregir 10 archivos FormRequest para:
1. Agregar `messages()` con español
2. Usar `Rule::unique()` + `withoutTrashed()` para SoftDeletes
3. Corregir inconsistencias menores

---

## Archivo 1: StoreUserRequest.php

### Cambios necesarios:

**1. Agregar import:**
```php
use Illuminate\Validation\Rule;
```

**2. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**3. Cambiar reglas rules():**
```php
'cedula' => ['required', 'string', 'max:20', Rule::unique('users', 'cedula')->withoutTrashed()],
'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()],
'password' => ['required', 'string', 'min:8', 'confirmed'],
```

**4. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'last_name.required' => 'El apellido es obligatorio.',
        'last_name.max' => 'El apellido no puede exceder los :max caracteres.',
        'cedula.required' => 'La cedula es obligatoria.',
        'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
        'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
        'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
        'email.required' => 'El correo electronico es obligatorio.',
        'email.email' => 'El correo electronico debe ser una direccion valida.',
        'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
        'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
        'password.required' => 'La contrasena es obligatoria.',
        'password.min' => 'La contrasena debe tener al menos :min caracteres.',
        'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        'role_id.required' => 'El rol es obligatorio.',
        'role_id.exists' => 'El rol seleccionado no es valido.',
    ];
}
```

---

## Archivo 2: UpdateUserRequest.php

### Cambios necesarios:

**1. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**2. Agregar withoutTrashed a reglas:**
```php
'cedula' => ['required', 'string', 'max:20', Rule::unique('users', 'cedula')->ignore($this->route('user')->id)->withoutTrashed()],
'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user')->id)->withoutTrashed()],
```

**3. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'last_name.required' => 'El apellido es obligatorio.',
        'last_name.max' => 'El apellido no puede exceder los :max caracteres.',
        'cedula.required' => 'La cedula es obligatoria.',
        'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
        'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
        'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
        'email.required' => 'El correo electronico es obligatorio.',
        'email.email' => 'El correo electronico debe ser una direccion valida.',
        'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
        'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
        'password.min' => 'La contrasena debe tener al menos :min caracteres.',
        'role_id.required' => 'El rol es obligatorio.',
        'role_id.exists' => 'El rol seleccionado no es valido.',
    ];
}
```

---

## Archivo 3: RegisterUserRequest.php

### Cambios necesarios:

**1. Agregar import:**
```php
use Illuminate\Validation\Rule;
```

**2. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**3. Cambiar reglas rules():**
```php
'cedula' => ['required', 'string', 'max:20', Rule::unique('users', 'cedula')->withoutTrashed()],
'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->withoutTrashed()],
```

**4. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'second_name.required' => 'El segundo nombre es obligatorio.',
        'second_name.max' => 'El segundo nombre no puede exceder los :max caracteres.',
        'last_name.required' => 'El apellido es obligatorio.',
        'last_name.max' => 'El apellido no puede exceder los :max caracteres.',
        'second_last_name.required' => 'El segundo apellido es obligatorio.',
        'second_last_name.max' => 'El segundo apellido no puede exceder los :max caracteres.',
        'cedula.required' => 'La cedula es obligatoria.',
        'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
        'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
        'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
        'email.required' => 'El correo electronico es obligatorio.',
        'email.email' => 'El correo electronico debe ser una direccion valida.',
        'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
        'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
        'password.required' => 'La contrasena es obligatoria.',
        'password.min' => 'La contrasena debe tener al menos :min caracteres.',
        'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
    ];
}
```

---

## Archivo 4: ProfileUpdateRequest.php

### Cambios necesarios:

**1. Agregar método authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
public function authorize(): bool
{
    return true;
}
```

**2. Cambiar reglas rules():**
```php
'cedula' => ['required', 'string', 'max:20', Rule::unique('users', 'cedula')->ignore($this->user()->id)->withoutTrashed()],
'telefono' => ['nullable', 'string', 'max:20'],
```

**3. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'last_name.required' => 'El apellido es obligatorio.',
        'last_name.max' => 'El apellido no puede exceder los :max caracteres.',
        'cedula.required' => 'La cedula es obligatoria.',
        'cedula.max' => 'La cedula no puede exceder los :max caracteres.',
        'cedula.unique' => 'Ya existe un usuario registrado con esta cedula.',
        'telefono.max' => 'El telefono no puede exceder los :max caracteres.',
        'email.required' => 'El correo electronico es obligatorio.',
        'email.email' => 'El correo electronico debe ser una direccion valida.',
        'email.max' => 'El correo electronico no puede exceder los :max caracteres.',
        'email.unique' => 'Ya existe un usuario registrado con este correo electronico.',
    ];
}
```

---

## Archivo 5: StoreRoleRequest.php

### Cambios necesarios:

**1. Agregar import:**
```php
use Illuminate\Validation\Rule;
```

**2. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**3. Cambiar reglas rules():**
```php
'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::unique('roles', 'key')->withoutTrashed()],
'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->withoutTrashed()],
```

**4. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'key.required' => 'La clave del rol es obligatoria.',
        'key.max' => 'La clave no puede exceder los :max caracteres.',
        'key.regex' => 'La clave solo puede contener minusculas, numeros y guiones bajos.',
        'key.unique' => 'Ya existe un rol registrado con esta clave.',
        'name.required' => 'El nombre del rol es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'name.unique' => 'Ya existe un rol registrado con este nombre.',
        'description.required' => 'La descripcion es obligatoria.',
        'description.max' => 'La descripcion no puede exceder los :max caracteres.',
        'status.boolean' => 'El estado seleccionado no es valido.',
        'permissions.array' => 'Los permisos deben ser un arreglo.',
        'permissions.exists' => 'Uno o mas permisos seleccionados no son validos.',
    ];
}
```

---

## Archivo 6: UpdateRoleRequest.php

### Cambios necesarios:

**1. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**2. Agregar withoutTrashed a reglas:**
```php
'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::unique('roles', 'key')->ignore($this->route('role')->id)->withoutTrashed()],
'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($this->route('role')->id)->withoutTrashed()],
```

**3. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'key.required' => 'La clave del rol es obligatoria.',
        'key.max' => 'La clave no puede exceder los :max caracteres.',
        'key.regex' => 'La clave solo puede contener minusculas, numeros y guiones bajos.',
        'key.unique' => 'Ya existe un rol registrado con esta clave.',
        'name.required' => 'El nombre del rol es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'name.unique' => 'Ya existe un rol registrado con este nombre.',
        'description.required' => 'La descripcion es obligatoria.',
        'description.max' => 'La descripcion no puede exceder los :max caracteres.',
        'status.boolean' => 'El estado seleccionado no es valido.',
        'permissions.array' => 'Los permisos deben ser un arreglo.',
        'permissions.exists' => 'Uno o mas permisos seleccionados no son validos.',
    ];
}
```

---

## Archivo 7: StorePermissionRequest.php

### Cambios necesarios:

**1. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**2. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre del permiso es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'module.required' => 'El modulo es obligatorio.',
        'module.max' => 'El modulo no puede exceder los :max caracteres.',
        'module.unique' => 'Ya existe un permiso registrado para este modulo y accion.',
        'action.required' => 'La accion es obligatoria.',
        'action.in' => 'La accion seleccionada no es valida.',
    ];
}
```

---

## Archivo 8: UpdatePermissionRequest.php

### Cambios necesarios:

**1. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**2. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre del permiso es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'module.required' => 'El modulo es obligatorio.',
        'module.max' => 'El modulo no puede exceder los :max caracteres.',
        'module.unique' => 'Ya existe un permiso registrado para este modulo y accion.',
        'action.required' => 'La accion es obligatoria.',
        'action.in' => 'La accion seleccionada no es valida.',
    ];
}
```

---

## Archivo 9: StoreAuthorRequest.php

### Cambios necesarios:

**1. Agregar import:**
```php
use Illuminate\Validation\Rule;
```

**2. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**3. Cambiar reglas rules():**
```php
'code' => ['required', 'string', 'max:255', Rule::unique('authors', 'code')->withoutTrashed()],
```

**4. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre del autor es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'code.required' => 'El codigo del autor es obligatorio.',
        'code.max' => 'El codigo no puede exceder los :max caracteres.',
        'code.unique' => 'Ya existe un autor registrado con este codigo.',
        'status.boolean' => 'El estado seleccionado no es valido.',
    ];
}
```

---

## Archivo 10: UpdateAuthorRequest.php

### Cambios necesarios:

**1. Actualizar docblock de authorize():**
```php
/**
 * Determina si el usuario esta autorizado para realizar esta solicitud.
 *
 * La autorizacion real la aplican el middleware 'admin' de la ruta y
 * el middleware del controlador; aqui se permite el paso para validar.
 */
```

**2. Agregar withoutTrashed a reglas:**
```php
'code' => ['required', 'string', 'max:255', Rule::unique('authors', 'code')->ignore($this->route('author')->id)->withoutTrashed()],
```

**3. Agregar método messages():**
```php
/**
 * Obtiene los mensajes de validacion personalizados.
 *
 * @return array<string, string>
 */
public function messages(): array
{
    return [
        'name.required' => 'El nombre del autor es obligatorio.',
        'name.max' => 'El nombre no puede exceder los :max caracteres.',
        'code.required' => 'El codigo del autor es obligatorio.',
        'code.max' => 'El codigo no puede exceder los :max caracteres.',
        'code.unique' => 'Ya existe un autor registrado con este codigo.',
        'status.boolean' => 'El estado seleccionado no es valido.',
    ];
}
```

---

## Verificación

Después de aplicar los cambios, ejecutar:
```bash
composer test
```

Para verificar que no hay errores de sintaxis o validación.
