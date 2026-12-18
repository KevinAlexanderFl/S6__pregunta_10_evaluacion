using AngularApp.Server.Data;
using AngularApp.Server.Model;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace AngularApp.Server.Controllers;

[ApiController]
[Route("api/[controller]")]
public class TuristasController : ControllerBase
{
    private readonly ServerDbContext db;

    public TuristasController(ServerDbContext contexto)
    {
        db = contexto;
    }

    [HttpGet]
    public IActionResult Listar()
    {
        return Ok(db.Turistas.OrderByDescending(x => x.TuristaId).ToList());
    }

    [HttpPost]
    public IActionResult Crear(TuristasModel datos)
    {
        datos.TuristaId = 0;
        db.Turistas.Add(datos);
        return Guardar();
    }

    [HttpPut("{id}")]
    public IActionResult Editar(int id, TuristasModel datos)
    {
        var registro = db.Turistas.Find(id);
        if (registro == null) return NotFound();
        registro.Nombre = datos.Nombre;
        registro.Apellido = datos.Apellido;
        registro.Email = datos.Email;
        registro.Telefono = datos.Telefono;
        return Guardar();
    }

    [HttpDelete("{id}")]
    public IActionResult Eliminar(int id)
    {
        var registro = db.Turistas.Find(id);
        if (registro == null) return NotFound();
        db.Turistas.Remove(registro);
        return Guardar();
    }

    private IActionResult Guardar()
    {
        try
        {
            db.SaveChanges();
            return NoContent();
        }
        catch (DbUpdateException ex) when (ex.InnerException is MySqlConnector.MySqlException mysql)
        {
            if (mysql.Number == 1451)
                return Conflict("El registro tiene reservas asociadas.");
            if (mysql.Number == 1062 || mysql.Number == 1452)
                return Conflict("El correo ya está registrado.");
            return BadRequest("No se pudieron guardar los datos.");
        }
    }
}
