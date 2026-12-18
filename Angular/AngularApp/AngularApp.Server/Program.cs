using AngularApp.Server.Data;
using Microsoft.EntityFrameworkCore;

var builder = WebApplication.CreateBuilder(args);
var conexion = builder.Configuration.GetConnectionString("MySql");
builder.Services.AddDbContext<ServerDbContext>(opciones =>
    opciones.UseMySql(conexion, new MySqlServerVersion(new Version(8, 0, 0))));
builder.Services.AddControllers();

var app = builder.Build();
using (var scope = app.Services.CreateScope())
{
    var db = scope.ServiceProvider.GetRequiredService<ServerDbContext>();
    db.Database.Migrate();
}
app.MapControllers();
app.Run();
