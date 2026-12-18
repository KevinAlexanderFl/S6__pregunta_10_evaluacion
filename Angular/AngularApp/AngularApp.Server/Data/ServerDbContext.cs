using AngularApp.Server.Model;
using Microsoft.EntityFrameworkCore;

namespace AngularApp.Server.Data;

public class ServerDbContext : DbContext
{
    public ServerDbContext(DbContextOptions<ServerDbContext> opciones) : base(opciones) { }

    public DbSet<DestinosModel> Destinos { get; set; }
    public DbSet<TuristasModel> Turistas { get; set; }
    public DbSet<ReservasModel> Reservas { get; set; }

    protected override void OnModelCreating(ModelBuilder modelBuilder)
    {
        modelBuilder.Entity<TuristasModel>().HasIndex(t => t.Email).IsUnique();
        var reservas = modelBuilder.Entity<ReservasModel>();
        reservas.HasIndex(r => new { r.DestinoId, r.TuristaId, r.FechaViaje }).IsUnique();
        reservas.HasOne<DestinosModel>().WithMany().HasForeignKey(r => r.DestinoId).OnDelete(DeleteBehavior.Restrict);
        reservas.HasOne<TuristasModel>().WithMany().HasForeignKey(r => r.TuristaId).OnDelete(DeleteBehavior.Restrict);
    }
}
