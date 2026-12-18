using AngularApp.Server.Data;
using AngularApp.Server.Model;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace AngularApp.Server.Controllers;

[ApiController]
[Route("api/[controller]")]
public class ReservasController : ControllerBase
{
    private readonly ServerDbContext db;

    public ReservasController(ServerDbContext contexto)
    {
        db = contexto;
    }

    [HttpGet]
    public IActionResult Listar()
    {
        return Ok(db.Reservas.OrderByDescending(x => x.ReservaId).ToList());
    }

    [HttpPost]
    public IActionResult Crear(ReservasModel datos)
    {
        if (datos.FechaViaje < DateOnly.FromDateTime(DateTime.UtcNow.AddHours(-5)))
            return BadRequest("La fecha de viaje no puede ser anterior a hoy.");
        datos.ReservaId = 0;
        db.Reservas.Add(datos);
        return Guardar();
    }

    [HttpPut("{id}")]
    public IActionResult Editar(int id, ReservasModel datos)
    {
        var registro = db.Reservas.Find(id);
        if (registro == null) return NotFound();
        if (datos.FechaViaje < DateOnly.FromDateTime(DateTime.UtcNow.AddHours(-5)))
            return BadRequest("La fecha de viaje no puede ser anterior a hoy.");
        registro.DestinoId = datos.DestinoId;
        registro.TuristaId = datos.TuristaId;
        registro.FechaViaje = datos.FechaViaje;
        return Guardar();
    }

    [HttpDelete("{id}")]
    public IActionResult Eliminar(int id)
    {
        var registro = db.Reservas.Find(id);
        if (registro == null) return NotFound();
        db.Reservas.Remove(registro);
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
