using AngularApp.Server.Data;
using AngularApp.Server.Model;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace AngularApp.Server.Controllers;

[ApiController]
[Route("api/[controller]")]
public class DestinosController : ControllerBase
{
    private readonly ServerDbContext db;

    public DestinosController(ServerDbContext contexto)
    {
        db = contexto;
    }

    [HttpGet]
    public IActionResult Listar()
    {
        return Ok(db.Destinos.OrderByDescending(x => x.DestinoId).ToList());
    }

    [HttpPost]
    public IActionResult Crear(DestinosModel datos)
    {
        datos.DestinoId = 0;
        db.Destinos.Add(datos);
        return Guardar();
    }

    [HttpPut("{id}")]
    public IActionResult Editar(int id, DestinosModel datos)
    {
        var registro = db.Destinos.Find(id);
        if (registro == null) return NotFound();
        registro.Nombre = datos.Nombre;
        registro.Pais = datos.Pais;
        registro.Descripcion = datos.Descripcion;
        registro.Costo = datos.Costo;
        return Guardar();
    }

    [HttpDelete("{id}")]
    public IActionResult Eliminar(int id)
    {
        var registro = db.Destinos.Find(id);
        if (registro == null) return NotFound();
        db.Destinos.Remove(registro);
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
                return Conflict("Revise el destino y el turista. La reserva no puede repetirse.");
            return BadRequest("No se pudieron guardar los datos.");
        }
    }
}
